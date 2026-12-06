<style>
    :root {
        /* EterHost Nether Pixel Tokens (Light Warm Quartz Fallback) */
        --px: 3px;
        --nether-bg: #F6EFE6;
        --nether-panel: #FFF9F2;
        --nether-panel-2: #EFE4D8;
        --nether-slot: #E4D5C5;
        --nether-frame: #3D2832;
        --nether-ink: #2A1921;
        --nether-ink-2: #624A55;
        --nether-drop: rgb(42 25 33 / 0.22);

        --nether-crimson: #C9342B;
        --nether-crimson-d: #8C1D24;
        --nether-crimson-l: #E65540;
        --nether-warped: #177A77;
        --nether-warped-d: #0F5856;
        --nether-warped-l: #29ABA4;
        --nether-gold: #F2B624;
        --nether-gold-d: #B87B0A;
        --nether-gold-l: #FFF1C2;
        --nether-amethyst: #9A5CE6;

        /* Paymenter semantic tokens (Light) */
        --color-primary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('primary', '4 68% 44%'))) }};
        --color-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('secondary', '41 88% 45%'))) }};
        --color-neutral: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('neutral', '22 22% 78%'))) }};

        --color-base: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('base', '330 22% 14%'))) }};
        --color-muted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('muted', '18 16% 38%'))) }};
        --color-inverted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('inverted', '32 60% 96%'))) }};

        --color-success: 158 64% 36%;
        --color-error: 4 74% 52%;
        --color-warning: 41 90% 48%;
        --color-inactive: 330 12% 48%;
        --color-info: 178 68% 36%;

        --color-background: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('background', '34 48% 94%'))) }};
        --color-background-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('background-secondary', '36 65% 98%'))) }};
    }

    .dark {
        /* EterHost Default Nether Dark Mode (Polished Blackstone + Crimson Nylium + Nether Gold + Warped Teal) */
        --nether-bg: #150F13;
        --nether-panel: #21171D;
        --nether-panel-2: #2C1F27;
        --nether-slot: #110B0F;
        --nether-frame: #4C3643;
        --nether-ink: #F7EDE2;
        --nether-ink-2: #CCB8AE;
        --nether-drop: #070406;

        --nether-crimson: #CF372E;
        --nether-crimson-d: #8F1E25;
        --nether-crimson-l: #EA5945;
        --nether-warped: #18827E;
        --nether-warped-d: #105A58;
        --nether-warped-l: #2EB8B0;
        --nether-gold: #F5BA26;
        --nether-gold-d: #B67B0C;
        --nether-gold-l: #362712;
        --nether-amethyst: #B07BFF;

        --color-primary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-primary', '4 68% 49%'))) }};
        --color-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-secondary', '43 94% 56%'))) }};
        --color-neutral: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-neutral', '328 18% 26%'))) }};

        --color-base: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-base', '31 56% 93%'))) }};
        --color-muted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-muted', '20 24% 74%'))) }};
        --color-inverted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-inverted', '330 24% 9%'))) }};

        --color-success: 162 68% 45%;
        --color-error: 4 78% 60%;
        --color-warning: 43 94% 56%;
        --color-inactive: 330 12% 52%;
        --color-info: 178 66% 45%;

        --color-background: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-background', '324 18% 7%'))) }};
        --color-background-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-background-secondary', '326 19% 11%'))) }};
    }
</style>
