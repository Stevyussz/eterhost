@props([
    'name' => 'netherPortal',
    'size' => 40,
])

@php
    $K = '#120A0E';
    $sprites = [
        'netherPortal' => [
            'grid' => [
                '.oooooooooo.',
                'oOooooooooOo',
                'ooPPPPPPPPoo',
                'ooPpPppPPpoo',
                'ooPPpPPpPPoo',
                'ooPpPPpPPpoo',
                'ooPPppPpPPoo',
                'ooPpPPpPPpoo',
                'ooPPpPPpPPoo',
                'ooPPPPPPPPoo',
                'oOooooooooOo',
                '.oooooooooo.',
            ],
            'palette' => [
                'o' => '#1B1124',
                'O' => '#3A2352',
                'P' => '#8A3FFC',
                'p' => '#D0A2FF',
            ],
        ],
        'copper' => [
            'grid' => [
                '............',
                '............',
                '...kkkkkkk..',
                '..kccowwcck.',
                '.kccwccccCk.',
                'kCCCCCCCtCk.',
                'kCccccccCCk.',
                'kCCCCCCCCtk.',
                '.kkkkkkkkk..',
                '............',
                '............',
                '............',
            ],
            'palette' => [
                'k' => $K,
                'c' => '#DF7A4B',
                'C' => '#A64D2B',
                'o' => '#F5A06E',
                'w' => '#FFE3C8',
                't' => '#4CB89F',
            ],
        ],
        'iron' => [
            'grid' => [
                '............',
                '............',
                '...kkkkkkk..',
                '..kssswwssk.',
                '.ksswssssSk.',
                'kSSSSSSSSSk.',
                'kSsssssssSk.',
                'kSSSSSSSSSk.',
                '.kkkkkkkkk..',
                '............',
                '............',
                '............',
            ],
            'palette' => [
                'k' => $K,
                's' => '#D6DCE5',
                'S' => '#8E99A8',
                'w' => '#FFFFFF',
            ],
        ],
        'gold' => [
            'grid' => [
                '............',
                '............',
                '...kkkkkkk..',
                '..kyyywyyyk.',
                '.kyywyyyyYk.',
                'kYYYYYYYYYk.',
                'kYyyyyyyyYk.',
                'kYYYYYYYYYk.',
                '.kkkkkkkkk..',
                '............',
                '............',
                '............',
            ],
            'palette' => [
                'k' => $K,
                'y' => '#F7CF4F',
                'Y' => '#C9840E',
                'w' => '#FFF6CC',
            ],
        ],
        'diamond' => [
            'grid' => [
                '....kkkk....',
                '...kcccCk...',
                '..kcCwccCk..',
                '.kcwcccccCk.',
                'kCcccccccCCk',
                'kccccccccCCk',
                '.kCcccccCCk.',
                '..kCcccCCk..',
                '...kCcCCk...',
                '....kCCk....',
                '.....kk.....',
                '............',
            ],
            'palette' => [
                'k' => $K,
                'c' => '#4DD8DF',
                'C' => '#1A8591',
                'w' => '#E9FFFF',
            ],
        ],
        'netherite' => [
            'grid' => [
                '............',
                '............',
                '...kkkkkkk..',
                '..knnnlnnnk.',
                '.knnlggggNk.',
                'kNNNNNNNNNk.',
                'kNnnngnnnNk.',
                'kNNNNNNNNNk.',
                '.kkkkkkkkk..',
                '............',
                '............',
                '............',
            ],
            'palette' => [
                'k' => $K,
                'n' => '#665863',
                'N' => '#3D333C',
                'l' => '#9E8C9B',
                'g' => '#F5BA26',
            ],
        ],
        'crimsonBlock' => [
            'grid' => [
                'lRRlRRRlRRlR',
                'RrRRlRRrRRRl',
                'rRRrRRrRRrRR',
                'NrNRNrNRrNrN',
                'NNnNNNnNNbNN',
                'NbNNNNNNNNnN',
                'NNNnNbNNnNNN',
                'nNNNNNNNNNbN',
                'NNbNNnNNNNNN',
                'NNNNNNNbNnNN',
                'NnNNbNNNNNNN',
                'NNNNNNnNNNbN',
            ],
            'palette' => [
                'l' => '#E65540',
                'R' => '#B92929',
                'r' => '#881B22',
                'N' => '#5C242B',
                'n' => '#3E161C',
                'b' => '#733037',
            ],
        ],
        'blaze' => [
            'grid' => [
                '......kk....',
                '.....kffk...',
                '....kfyffk..',
                '...kffywffk.',
                '..kffyywfffk',
                '..kfywwyfffk',
                '..kffyyffffk',
                '...kffooffk.',
                '....kfoofk..',
                '.....kook...',
                '......kk....',
                '............',
            ],
            'palette' => [
                'k' => $K,
                'o' => '#C9342B',
                'f' => '#F26A24',
                'y' => '#F5BA26',
                'w' => '#FFF4C2',
            ],
        ],
        'warpedBlock' => [
            'grid' => [
                'lTTlTTTlTTlT',
                'TtTTlTTtTTTl',
                'tTTtTTtTTtTT',
                'NtNTNtNTtNtN',
                'NNnNNNnNNbNN',
                'NbNNNNNNNNnN',
                'NNNnNbNNnNNN',
                'nNNNNNNNNNbN',
                'NNbNNnNNNNNN',
                'NNNNNNNbNnNN',
                'NnNNbNNNNNNN',
                'NNNNNNnNNNbN',
            ],
            'palette' => [
                'l' => '#3EE0D4',
                'T' => '#18827E',
                't' => '#105A58',
                'N' => '#3B2531',
                'n' => '#26161F',
                'b' => '#4E3240',
            ],
        ],
        'chest' => [
            'grid' => [
                '.kkkkkkkkkk.',
                'kBbbbbbbbbBk',
                'kbBBBBBBBBbk',
                'kbbbbbbbbbbk',
                'kkkkkkkkkkkk',
                'kBbbbkkbbbBk',
                'kbbbbkykbbbk',
                'kbBBBkkBBBbk',
                'kbbbbbbbbbbk',
                'kbBBBBBBBBbk',
                'kbbbbbbbbbbk',
                'kkkkkkkkkkkk',
            ],
            'palette' => [
                'k' => $K,
                'b' => '#B06A38',
                'B' => '#7E4520',
                'y' => '#F5BA26',
            ],
        ],
    ];

    $sprite = $sprites[$name] ?? $sprites['netherPortal'];
    $grid = $sprite['grid'];
    $palette = $sprite['palette'];
    $pathsByColor = [];

    foreach ($grid as $y => $row) {
        $len = strlen($row);
        for ($x = 0; $x < $len; $x++) {
            $ch = $row[$x];
            if ($ch !== '.' && isset($palette[$ch])) {
                $color = $palette[$ch];
                $pathsByColor[$color] = ($pathsByColor[$color] ?? '') . "M{$x} {$y}h1v1h-1z";
            }
        }
    }
@endphp

<svg
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 12 12"
    shape-rendering="crispEdges"
    aria-hidden="true"
    {{ $attributes->merge(['class' => 'inline-block shrink-0']) }}
>
    @foreach ($pathsByColor as $color => $d)
        <path fill="{{ $color }}" d="{{ $d }}" />
    @endforeach
</svg>
