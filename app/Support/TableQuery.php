<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

class TableQuery
{
    public const ALLOWED_PER_PAGE = [10, 12, 25, 50];

    /**
     * Resuelve la cantidad de registros por página permitida desde el backend.
     */
    public static function perPage(Request $request, string $param = 'per_page', int $default = 10): int
    {
        $value = (int) $request->input($param, $default);
        return in_array($value, self::ALLOWED_PER_PAGE, true) ? $value : $default;
    }

    /**
     * Valida y resuelve el criterio y dirección de ordenamiento usando lista blanca de columnas.
     *
     * @param array<string, string> $allowedColumns Mapa [clave_url => columna_sql o 'raw:expresion']
     * @return array{key: string, column: string, dir: string, is_custom: bool}
     */
    public static function sort(
        Request $request,
        array $allowedColumns,
        string $defaultKey,
        string $defaultDir = 'desc',
        string $sortParam = 'sort',
        string $dirParam = 'dir'
    ): array {
        $requestedKey = (string) $request->input($sortParam, '');
        $requestedDir = strtolower((string) $request->input($dirParam, ''));

        $key = array_key_exists($requestedKey, $allowedColumns) ? $requestedKey : $defaultKey;
        $dir = in_array($requestedDir, ['asc', 'desc'], true) ? $requestedDir : $defaultDir;

        $isCustom = ($requestedKey !== '' && $key !== $defaultKey)
            || ($requestedDir !== '' && $dir !== $defaultDir);

        return [
            'key' => $key,
            'column' => $allowedColumns[$key],
            'dir' => $dir,
            'is_custom' => $isCustom,
        ];
    }

    /**
     * Aplica ordenamiento seguro al Query Builder.
     */
    public static function applySort(Builder $query, array $sort, ?string $tieColumn = null, string $tieDir = 'desc'): Builder
    {
        $col = $sort['column'];
        $dir = $sort['dir'] === 'asc' ? 'asc' : 'desc';

        if (str_starts_with($col, 'raw:')) {
            $query->orderByRaw(substr($col, 4) . ' ' . $dir);
        } else {
            $query->orderBy($col, $dir);
        }

        if ($tieColumn && $tieColumn !== $col) {
            $tieDirection = $tieDir === 'asc' ? 'asc' : 'desc';
            $query->orderBy($tieColumn, $tieDirection);
        }

        return $query;
    }

    /**
     * Aplica búsqueda insensible a mayúsculas/minúsculas (PostgreSQL y SQLite) y multi-palabra.
     *
     * @param array<int, string> $columns Columnas propias o calificadas
     * @param array<int, string> $concatExpressions Expresiones SQL concatenadas
     * @param array<string, array<int, string>> $relations Mapa [relacion => [columnas]]
     */
    public static function applySearch(
        Builder $query,
        ?string $term,
        array $columns,
        array $concatExpressions = [],
        array $relations = []
    ): Builder {
        $clean = preg_replace('/\s+/u', ' ', trim((string) $term));
        if ($clean === '' || $clean === null) {
            return $query;
        }

        $lower = mb_strtolower($clean, 'UTF-8');
        $pattern = '%' . $lower . '%';
        $tokens = array_values(array_filter(explode(' ', $lower)));

        return $query->where(function (Builder $sub) use ($pattern, $tokens, $columns, $concatExpressions, $relations) {
            $first = true;
            $addLike = function (string $col, string $pat) use ($sub, &$first) {
                $expr = "LOWER(COALESCE(CAST({$col} AS TEXT), '')) LIKE ?";
                if (config('database.default') === 'mysql') {
                    $expr = "LOWER(COALESCE(CAST({$col} AS CHAR), '')) LIKE ?";
                }
                if ($first) {
                    $sub->whereRaw($expr, [$pat]);
                    $first = false;
                } else {
                    $sub->orWhereRaw($expr, [$pat]);
                }
            };

            foreach ($columns as $col) {
                $addLike($col, $pattern);
            }

            foreach ($concatExpressions as $expr) {
                if ($first) {
                    $sub->whereRaw("LOWER({$expr}) LIKE ?", [$pattern]);
                    $first = false;
                } else {
                    $sub->orWhereRaw("LOWER({$expr}) LIKE ?", [$pattern]);
                }
            }

            foreach ($relations as $relation => $relCols) {
                $sub->orWhereHas($relation, function (Builder $relQuery) use ($relCols, $pattern) {
                    $relQuery->where(function (Builder $inner) use ($relCols, $pattern) {
                        foreach ($relCols as $idx => $relCol) {
                            $sql = "LOWER(COALESCE(CAST({$relCol} AS TEXT), '')) LIKE ?";
                            if (config('database.default') === 'mysql') {
                                $sql = "LOWER(COALESCE(CAST({$relCol} AS CHAR), '')) LIKE ?";
                            }
                            if ($idx === 0) {
                                $inner->whereRaw($sql, [$pattern]);
                            } else {
                                $inner->orWhereRaw($sql, [$pattern]);
                            }
                        }
                    });
                });
            }

            if (count($tokens) > 1) {
                $sub->orWhere(function (Builder $tokenGroup) use ($tokens, $columns, $relations) {
                    foreach ($tokens as $token) {
                        $tPattern = '%' . $token . '%';
                        $tokenGroup->where(function (Builder $fieldGroup) use ($tPattern, $columns, $relations) {
                            foreach ($columns as $idx => $col) {
                                $sql = "LOWER(COALESCE(CAST({$col} AS TEXT), '')) LIKE ?";
                                if (config('database.default') === 'mysql') {
                                    $sql = "LOWER(COALESCE(CAST({$col} AS CHAR), '')) LIKE ?";
                                }
                                if ($idx === 0) {
                                    $fieldGroup->whereRaw($sql, [$tPattern]);
                                } else {
                                    $fieldGroup->orWhereRaw($sql, [$tPattern]);
                                }
                            }
                            foreach ($relations as $relation => $relCols) {
                                $fieldGroup->orWhereHas($relation, function (Builder $relQuery) use ($relCols, $tPattern) {
                                    $relQuery->where(function (Builder $inner) use ($relCols, $tPattern) {
                                        foreach ($relCols as $idx => $relCol) {
                                            $sql = "LOWER(COALESCE(CAST({$relCol} AS TEXT), '')) LIKE ?";
                                            if (config('database.default') === 'mysql') {
                                                $sql = "LOWER(COALESCE(CAST({$relCol} AS CHAR), '')) LIKE ?";
                                            }
                                            if ($idx === 0) {
                                                $inner->whereRaw($sql, [$tPattern]);
                                            } else {
                                                $inner->orWhereRaw($sql, [$tPattern]);
                                            }
                                        }
                                    });
                                });
                            }
                        });
                    }
                });
            }
        });
    }

    /**
     * Ordena una colección en backend usando extractores permitidos.
     *
     * @param array<string, callable> $extractors
     */
    public static function sortCollection(Collection $items, string $key, string $dir, array $extractors): Collection
    {
        if (!isset($extractors[$key])) {
            return $items->values();
        }

        $extractor = $extractors[$key];
        $sorted = $items->sortBy($extractor, SORT_NATURAL | SORT_FLAG_CASE, $dir === 'desc');

        return $sorted->values();
    }

    /**
     * Pagina en backend una colección (para fuentes Firebase / mixtas / archivos locales).
     */
    public static function paginateCollection(
        Collection $items,
        Request $request,
        int $perPage = 10,
        string $pageName = 'page'
    ): LengthAwarePaginator {
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) Paginator::resolveCurrentPage($pageName), $lastPage));
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => $pageName,
            ]
        );

        return $paginator->appends($request->except($pageName));
    }
}
