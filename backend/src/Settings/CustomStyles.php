<?php

declare(strict_types=1);

namespace App\Settings;

use App\Resource\Color;
use Symfony\Component\Filesystem\Filesystem;

/** Apparence choisie dans l'administration : les couleurs du thème « perso », et du CSS ajouté à tous les thèmes. */
final readonly class CustomStyles
{
    /** Couleurs réglables et leur valeur de départ. Chacune remplace la variable CSS du même nom dans les thèmes. */
    public const COLORS = [
        'header_bgcolor' => '#FFFFFF',
        'header_text' => '#337AB7',
        'header_hover' => '#23527C',
        'menuG_bgcolor' => '#FFFFFF',
        'menuG_color' => '#333333',
        'lien_classique' => '#337AB7',
        'cal_titrecolor' => '#333333',
        'cal_titrebgcolor' => '#FFFFFF',
        'cal_joursbgcolor' => '#FFFFFF',
        'cal_jourscolor' => '#333333',
        'cal_sembgcolor' => '#FFFFFF',
        'cal_semcolor' => '#337AB7',
        'cal_semhovercolor' => '#23527C',
        'cal_weekbgcolor' => '#FFFFFF',
        'cal_weekcolor' => '#337AB7',
        'cal_cellbgcolor' => '#FFFFFF',
        'cal_cellcolor' => '#337AB7',
        'cal_cellhoverbgcolor' => '#FFFFFF',
        'cal_cellhovercolor' => '#23527C',
        'cal_current_day_bgcolor' => '#FFFFFF',
        'cal_current_day_color' => '#000000',
        'pl2_titrebgcolor' => '#FFFFFF',
        'pl2_titrecolor' => '#777777',
        'pl2_entetebgcolor' => '#FFFFFF',
        'pl2_entetecolor' => '#337AB7',
        'pl2_cellbgcolor' => '#FFFFFF',
        'pl2_cellcolor' => '#337AB7',
        'icons_color' => '#333333',
        'btn_primary_color' => '#FFFFFF',
        'btn_primary_bgcolor' => '#337AB7',
        'btn_primary_bordcolor' => '#2E6DA4',
        'active_btn_primary_color' => '#FFFFFF',
        'active_btn_primary_bgcolor' => '#2C6CA3',
        'active_btn_primary_bordcolor' => '#2E6DA4',
        'focus_btn_primary_bgcolor' => '#286090',
        'focus_btn_primary_bordcolor' => '#204D74',
        'focus_btn_primary_color' => '#FFFFFF',
    ];
    private const IRREGULAR_VARIABLES = ['cal_current_day_bgcolor' => '--cal-current-day-bg', 'cal_current_day_color' => '--cal-current-day-col'];

    /** Ce qui pourrait exécuter du code ou charger une autre feuille de style. */
    private const FORBIDDEN_CSS = '#<\s*[a-z/!?]|(?:javascript|vbscript|data|php)\s*:|expression\s*\(|behavior\s*:|@import#i';

    /** Change à chaque modification, pour que les navigateurs rechargent les feuilles de style. */
    private const VERSION = 'sp_time';

    public function __construct(private Settings $settings, private string $directory)
    {
    }

    /** Nom du réglage qui garde une couleur. */
    public static function setting(string $color): string
    {
        return 'sp_'.$color;
    }

    /** Feuille des couleurs choisies, vide si elles ne l'ont jamais été : le thème garde alors les siennes. */
    public function colorSheet(): string
    {
        $variables = [];
        foreach (self::COLORS as $name => $default) {
            if ($this->settings->has(self::setting($name))) {
                $variables[] = \sprintf("  %s: %s;\n", self::IRREGULAR_VARIABLES[$name] ?? '--'.strtr($name, '_', '-'), Color::valid($this->settings->string(self::setting($name)), $default));
            }
        }

        return [] === $variables ? '' : ":root {\n".implode('', $variables)."}\n";
    }

    public function resetColors(): void
    {
        foreach (array_keys(self::COLORS) as $name) {
            $this->settings->remove(self::setting($name));
        }
        $this->touch();
    }

    /** CSS écrit par l'administrateur. */
    public function css(): string
    {
        return is_file($this->file()) ? (string) file_get_contents($this->file()) : '';
    }

    public static function isAcceptable(string $css): bool
    {
        return 1 !== preg_match(self::FORBIDDEN_CSS, $css);
    }

    public function writeCss(string $css): void
    {
        $files = new Filesystem();
        '' === trim($css) ? $files->remove($this->file()) : $files->dumpFile($this->file(), $css);
        $this->touch();
    }

    public function version(): string
    {
        return $this->settings->string(self::VERSION);
    }

    public function touch(): void
    {
        $this->settings->write(self::VERSION, (string) hrtime(true));
    }

    private function file(): string
    {
        return $this->directory.'/perso-css.css';
    }
}
