<!DOCTYPE html>
<html lang="id" data-theme="light" data-brand="serangkab">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        @include('layouts.partials.head-meta')

        {{-- Anti-FOUC: terapkan tema tersimpan sebelum paint --}}
        <script>
            document.documentElement.dataset.theme = localStorage.getItem('theme') === 'dark' ? 'dark' : 'light';
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-background-secondary text-content-primary antialiased">
        <header class="border-b border-stroke-primary bg-background-primary">
            <div class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
                <a
                    href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}"
                    class="flex items-center gap-3"
                    aria-label="NOC"
                >
                    <div class="min-w-0">
                        <svg class="h-5 text-guide-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 214 91" fill="none">
                            <g id="NOC" filter="url(#filter0_d_37_3921)">
                                <path id="C" d="M171.797 15.6626C174.782 14.233 176.995 13.6123 180.873 13.1175C183.509 12.7813 190.587 12.9154 193.447 13.3561C197.82 14.0297 204.257 15.5014 204.799 15.9512C205.002 16.1194 205.032 16.4163 204.95 17.4309C204.716 20.3147 203.827 21.5517 201.665 22.0034C200.365 22.275 196.358 22.1052 193.823 21.6711C187.438 20.5777 182.653 20.8331 179.471 22.4372C176.244 24.0634 172.993 27.4497 171.179 31.0728C169.71 34.0064 168.596 37.8334 168.122 41.5701C167.701 44.8884 167.851 49.7961 168.463 52.7098C169.862 59.3791 172.968 64.9151 177.041 68.0023C180.734 70.8004 186.429 71.5837 193.557 70.2741C196.054 69.8153 199.451 69.5323 200.774 69.6725C203.175 69.9271 204.328 70.9523 204.819 73.2675C205.068 74.4395 205.06 75.3626 204.798 75.7158C204.352 76.3182 200.635 77.2783 195.555 78.1026C186.674 79.5445 181.11 79.3573 175.134 77.4155C171.522 76.2419 167.358 73.8619 164.341 71.2461C159.202 66.7911 155.255 59.3514 153.925 51.6127C153.505 49.1704 153.504 42.8546 153.924 40.3042C154.909 34.3178 157.032 29.1608 160.233 24.9767C163.089 21.2435 167.408 17.7647 171.797 15.6626Z" fill="currentColor"/>
                                <path id="O" d="M87.0292 22.3057C89.6019 19.7102 90.9301 18.6505 92.2068 18.1754C93.1543 17.8225 95.1897 17.9535 96.1089 18.4262C97.21 18.9925 98.1081 19.8928 98.628 20.9514C99.0359 21.7823 99.097 22.105 99.096 23.4259C99.0943 25.4766 98.88 25.8373 95.7458 29.0618C94.3373 30.5108 92.9833 31.9621 92.7367 32.2871C91.4844 33.9376 89.7214 37.6967 89.0958 40.0511C88.718 41.4719 88.6692 41.9909 88.6669 44.6082C88.663 48.9272 89.1126 51.2137 90.5886 54.3789C92.6257 58.7474 96.1511 62.3106 100.616 64.5139C102.929 65.6554 104.779 66.2733 106.669 66.5362C108.323 66.7661 112.6 66.7712 113.995 66.5447C115.595 66.2851 117.961 65.4402 120 64.4004C125.655 61.5164 129.416 56.8212 131.339 50.2461C131.739 48.8774 131.779 48.4724 131.783 45.7053C131.79 41.3252 131.191 38.728 129.308 34.983C128.33 33.0381 127.837 32.4128 124.916 29.4177C123.422 27.886 121.977 26.253 121.704 25.7889C121.252 25.0203 121.208 24.8094 121.215 23.4259C121.221 22.1217 121.285 21.7875 121.665 21.063C122.236 19.974 123.349 18.902 124.415 18.4141C125.655 17.846 127.636 17.876 128.806 18.4809C131.495 19.8715 135.147 23.5795 137.786 27.5976C140.291 31.4107 142.145 36.7303 142.745 41.8184C143.052 44.427 142.849 48.9303 142.307 51.5284C140.885 58.3507 137.869 63.8757 132.999 68.58C130.241 71.2444 127.67 73.0351 124.283 74.6512C120.013 76.688 117.113 77.4131 111.966 77.731C107.199 78.0255 103.63 77.5379 99.2774 75.9979C89.8237 72.6524 82.3252 64.9395 79.0746 55.2171C78.2021 52.6079 77.8025 50.506 77.5851 47.3824C77.1646 41.3453 78.245 35.9318 80.9515 30.5148C82.5738 27.2678 83.9411 25.4211 87.0292 22.3057Z" fill="currentColor"/>
                                <path id="O-top" d="M105.087 10.6389C105.467 9.10247 107.326 7.51236 109.162 7.15151C110.191 6.94913 110.149 6.94913 111.256 7.1537C113.155 7.50494 113.991 8.19762 115.13 10.3638L115.723 11.4916L115.713 24.6321C115.707 31.8594 115.643 38.608 115.569 39.6291C115.41 41.8395 115.122 42.5187 113.866 43.6477C112.65 44.7414 111.436 45.1674 109.795 45.0759C108.278 44.9914 107.415 44.5647 106.288 43.3417C104.951 41.8912 104.882 41.5884 104.693 36.3379C104.488 30.6544 104.776 11.8968 105.087 10.6389Z" fill="currentColor"/>
                                <path id="N" d="M9.37521 71.4022C9.28828 70.3581 9.16828 56.7548 9.10853 41.1726L9 12.8413L13.0343 12.9228C17.4579 13.0125 18.0853 13.1178 20.3137 14.1457C23.0095 15.3889 26.2338 18.1636 28.4654 21.1605C29.8535 23.0247 33.4601 28.4902 41.8778 41.4859C51.065 55.6697 53.9036 59.9676 54.0839 59.9676C54.3955 59.9676 54.4523 56.0888 54.4532 34.7767L54.454 12.8771L57.3656 12.88C62.6061 12.8854 63.7886 13.3976 65.4732 16.3934L66.228 17.7355L66.2959 48.1594L66.3636 78.5833L63.236 78.4759C59.0119 78.3309 57.4067 77.9898 54.7541 76.6731C52.869 75.7376 51.7295 74.9364 50.1279 73.4205C47.577 71.0056 47.3074 70.6103 30.4853 44.6036C26.4304 38.3349 22.7401 32.6452 22.2848 31.9599L21.4569 30.7138L21.3538 34.9183C21.2972 37.2308 21.2402 47.9638 21.2272 58.7695L21.2037 78.4158L18.3766 78.2995C13.4532 78.0968 12.1201 77.7005 10.7867 76.0434C9.90485 74.9477 9.5823 73.8869 9.37521 71.4022Z" fill="currentColor"/>
                            </g>
                            <defs>
                                <filter id="filter0_d_37_3921" x="0" y="0" width="214" height="90.0491" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
                                    <feFlood flood-opacity="0" result="BackgroundImageFix"/>
                                    <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
                                    <feOffset dy="2"/>
                                    <feGaussianBlur stdDeviation="4.5"/>
                                    <feComposite in2="hardAlpha" operator="out"/>
                                    <feColorMatrix type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0"/>
                                    <feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_37_3921"/>
                                    <feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow_37_3921" result="shape"/>
                                </filter>
                            </defs>
                        </svg>

                        <p class="truncate text-xs text-content-tertiary">Network Operation Center Virtual</p>
                    </div>
                </a>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('admin.dashboard') }}" class="ina-button ina-button--secondary ina-button--md">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="ina-button ina-button--primary ina-button--md">Masuk</a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 flex items-center px-4 py-6 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="border-t border-stroke-primary">
            <div class="mx-auto w-full max-w-7xl px-4 py-6 text-center text-xs text-content-tertiary sm:px-6">
                &copy; {{ now()->year }} Dinas Komunikasi, Informatika, Statistik Dan Persandian Kabupaten Serang.
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
