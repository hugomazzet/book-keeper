<?php
// Filtre de la liste : année, période dans l'année, recherche par client.
// Le même filtre servira à l'export.

declare(strict_types=1);

final class Filtre
{
    /**
     * @param ?int   $annee     null = toutes les années
     * @param string $periode   '' (année entière), 't1' à 't4' ou 'm1' à 'm12'
     * @param string $recherche texte cherché dans le nom du client
     */
    private function __construct(
        public readonly ?int $annee,
        public readonly string $periode,
        public readonly string $recherche,
    ) {
    }

    /**
     * Lit le filtre dans l'adresse de la page. Une valeur invalide est remplacée
     * par la valeur par défaut : l'année en cours, en entier.
     *
     * @param int[] $annees années proposées
     */
    public static function depuis(array $get, array $annees, int $anneeEnCours): self
    {
        $texte = static fn (string $cle): string => is_string($get[$cle] ?? null) ? $get[$cle] : '';

        if ($texte('annee') === 'toutes') {
            $annee = null;
        } else {
            $annee = in_array((int) $texte('annee'), $annees, true) ? (int) $texte('annee') : $anneeEnCours;
        }

        $periode = $annee !== null && preg_match('/^(t[1-4]|m([1-9]|1[0-2]))$/D', $texte('periode')) === 1
            ? $texte('periode')
            : '';

        $recherche = mb_scrub($texte('client'), 'UTF-8');
        return new self($annee, $periode, mb_substr(trim($recherche), 0, 100));
    }

    /** Premier et dernier jour inclus, ou null pour toutes les années. */
    public function bornes(): ?array
    {
        if ($this->annee === null) {
            return null;
        }
        $numero = (int) substr($this->periode, 1);
        [$debut, $fin] = match ($this->periode[0] ?? '') {
            't'     => [$numero * 3 - 2, $numero * 3],
            'm'     => [$numero, $numero],
            default => [1, 12],
        };
        $dernier = new DateTimeImmutable(sprintf('%04d-%02d-01', $this->annee, $fin))->modify('last day of this month');
        return [sprintf('%04d-%02d-01', $this->annee, $debut), $dernier->format('Y-m-d')];
    }

    /** Vrai si cet encaissement apparaît dans la liste filtrée. */
    public function contient(array $encaissement): bool
    {
        $bornes = $this->bornes();
        $date   = $encaissement['date_encaissement'];
        return ($bornes === null || ($date >= $bornes[0] && $date <= $bornes[1]))
            && $this->accepteClient($encaissement['client']);
    }

    /** Le filtre sous forme de paramètres d'adresse. */
    public function parametres(): array
    {
        return array_filter([
            'annee'   => $this->annee === null ? 'toutes' : (string) $this->annee,
            'periode' => $this->periode,
            'client'  => $this->recherche,
        ], static fn (string $v): bool => $v !== '');
    }

    /** Vrai si tous les mots cherchés figurent dans le nom du client. */
    public function accepteClient(string $client): bool
    {
        $client = Format::sansAccents($client);
        foreach (preg_split('/\s+/u', Format::sansAccents($this->recherche), flags: PREG_SPLIT_NO_EMPTY) as $mot) {
            if (!str_contains($client, $mot)) {
                return false;
            }
        }
        return true;
    }

    public function libelle(): string
    {
        if ($this->annee === null) {
            return 'Toutes les années';
        }
        if ($this->periode === '') {
            return "Année $this->annee";
        }
        return ucfirst(self::libellePeriode($this->periode)) . " $this->annee";
    }

    /** La période, suivie de la recherche s'il y en a une. */
    public function libelleComplet(): string
    {
        return $this->libelle() . ($this->recherche !== '' ? " · « $this->recherche »" : '');
    }

    /** 't1' → 1er trimestre, 'm3' → mars */
    public static function libellePeriode(string $code): string
    {
        $numero = (int) substr($code, 1);
        return $code[0] === 't'
            ? ($numero === 1 ? '1er' : "{$numero}e") . ' trimestre'
            : Format::MOIS[$numero];
    }
}
