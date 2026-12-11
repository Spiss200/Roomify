<?php

namespace App\Services;

class SparqlBuilder
{
    protected array $patterns = [];
    protected string $keyword = '';
    protected array $terms = [];
    protected string $sort = 'harga_asc';

    public function keyword(string $q): self
    {
        $this->keyword = trim($q);
        return $this;
    }

    public function terms(array $terms): self
    {
        $clean = [];
        foreach ($terms as $t) {
            if (is_array($t)) {
                $alts = array_values(array_filter(array_map(fn ($x) => trim((string) $x), $t)));
                if (!empty($alts)) {
                    $clean[] = $alts;
                }
            } else {
                $s = trim((string) $t);
                if ($s !== '') {
                    $clean[] = $s;
                }
            }
        }
        $this->terms = $clean;
        return $this;
    }

    public function sort(string $sort): self
    {
        $this->sort = $sort;
        return $this;
    }

    public function facility(string $fac): self
    {
        $safeFac = preg_replace('/[^a-zA-Z0-9_-]/', '', $fac) ?? '';
        if ($safeFac !== '') {
            $this->patterns[] = "?h roomify:hasFacility roomify:$safeFac .";
        }
        return $this;
    }

    public function maxPrice(int $price): self
    {
        $this->patterns[] = "FILTER(?harga <= $price)";
        return $this;
    }

    public function minPrice(int $price): self
    {
        $this->patterns[] = "FILTER(?harga >= $price)";
        return $this;
    }

    public function minRating(float $r): self
    {
        $this->patterns[] = "FILTER(?rating >= " . number_format($r, 1, '.', '') . ")";
        return $this;
    }

    public function minStar(int $s): self
    {
        $this->patterns[] = "FILTER(?star >= $s)";
        return $this;
    }

    public static function escapeLiteral(string $value): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? '';
        $clean = str_replace(['\\', '"', "'"], ['\\\\', '\\"', "\\'"], $clean);
        return trim($clean);
    }

    public function landmark(string $name): self
    {
        $safe = self::escapeLiteral($name);
        $this->patterns[] = "?h roomify:nearLandmark ?lmf . ?lmf roomify:name \"$safe\" .";
        return $this;
    }

    public function onlyWithPrice(): self
    {
        $this->patterns[] = "FILTER(BOUND(?harga) && ?harga > 0)";
        return $this;
    }

    public function build(int $limit = 400): string
    {
        $extra = implode("\n  ", $this->patterns);

        $kwFilter = '';
        if (!empty($this->terms)) {
            $clauses = [];
            foreach ($this->terms as $t) {
                if (is_array($t)) {
                    $altClauses = [];
                    foreach ($t as $alt) {
                        $safe = self::escapeLiteral(mb_strtolower(trim((string) $alt), 'UTF-8'));
                        if ($safe !== '') {
                            $altClauses[] = "(CONTAINS(LCASE(?nama), '$safe') || CONTAINS(LCASE(?alamat), '$safe') || CONTAINS(LCASE(?desc), '$safe'))";
                        }
                    }
                    if (!empty($altClauses)) {
                        $clauses[] = '(' . implode(' || ', $altClauses) . ')';
                    }
                } else {
                    $safe = self::escapeLiteral(mb_strtolower(trim((string) $t), 'UTF-8'));
                    if ($safe !== '') {
                        $clauses[] = "(CONTAINS(LCASE(?nama), '$safe') || CONTAINS(LCASE(?alamat), '$safe') || CONTAINS(LCASE(?desc), '$safe'))";
                    }
                }
            }
            if (!empty($clauses)) {
                $kwFilter = "FILTER(\n    " . implode(" &&\n    ", $clauses) . "\n  )";
            }
        } elseif ($this->keyword !== '') {
            $safe = self::escapeLiteral(mb_strtolower($this->keyword, 'UTF-8'));
            $kwFilter = "FILTER(
      CONTAINS(LCASE(?nama), '$safe') ||
      CONTAINS(LCASE(?alamat), '$safe') ||
      CONTAINS(LCASE(?desc), '$safe')
    )";
        }

        $orderBy = match ($this->sort) {
            'harga_desc' => 'ORDER BY DESC(?harga)',
            'rating'     => 'ORDER BY DESC(?rating)',
            'nama'       => 'ORDER BY ASC(?nama)',
            default      => 'ORDER BY ASC(COALESCE(?harga, 999999999))',
        };

        return "PREFIX roomify: <https://roomify.example/ontology#>
SELECT ?id ?nama ?alamat ?harga ?rating ?star ?foto ?lat ?lon ?dataSource WHERE {
  ?h a roomify:Hotel ;
     roomify:name ?nama ;
     roomify:address ?alamat .
  OPTIONAL { ?h roomify:dataSource ?dataSource }
  OPTIONAL { ?h roomify:startPrice ?harga }
  OPTIONAL { ?h roomify:rating ?rating }
  OPTIONAL { ?h roomify:starRating ?star }
  OPTIONAL { ?h roomify:description ?desc }
  OPTIONAL { ?h roomify:latitude ?lat }
  OPTIONAL { ?h roomify:longitude ?lon }
  OPTIONAL { ?h roomify:hasPhoto ?p . ?p roomify:photoUrl ?foto }
  BIND(STRAFTER(STR(?h), \"#\") AS ?id)
  $extra
  $kwFilter
}
$orderBy
LIMIT $limit";
    }
}
