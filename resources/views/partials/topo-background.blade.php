<div class="sn-geo-bg" data-sn-topo-bg="true" aria-hidden="true">
    <div class="sn-topo-base"></div>

    <!-- Depth Layer 1: Lightweight Elevation Topographic Contours (GPU-composited drift) -->
    <div class="sn-topo-parallax sn-topo-parallax--far">
        <svg class="sn-topo-svg sn-topo-svg--far" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none">
            <g class="sn-topo-stroke-primary" stroke-width="1.35" stroke-linecap="round">
                <!-- Upper-left highland contour basin -->
                <path d="M-120 140 C 60 65, 220 35, 380 110 C 520 175, 540 315, 420 405 C 295 495, 95 470, -60 390 Z"/>
                <path d="M-30 195 C 92 148, 192 132, 290 178 C 378 218, 390 296, 318 350 C 242 406, 122 390, 8 335 Z"/>

                <!-- Upper-right Bukit Barisan ridge contours -->
                <path d="M980 -90 C 1150 -40, 1340 -25, 1520 85 C 1580 230, 1510 385, 1365 445 C 1205 510, 1020 440, 935 310 C 860 195, 865 25, 980 -90 Z"/>
                <path d="M1092 22 C 1200 54, 1312 72, 1412 140 C 1450 226, 1408 318, 1315 354 C 1215 392, 1102 348, 1052 268 C 1008 196, 1018 92, 1092 22 Z"/>

                <!-- Lower-left watershed valley contours -->
                <path d="M-110 610 C 85 520, 315 530, 490 640 C 645 738, 670 885, 555 985 C 405 1070, 115 1050, -90 960 Z"/>
                <path d="M12 712 C 132 652, 268 658, 378 726 C 468 782, 484 862, 418 916 C 325 964, 152 950, 22 894 Z"/>

                <!-- Lower-right coastal elevation lines -->
                <path d="M890 615 C 1060 535, 1290 540, 1485 635 C 1580 740, 1540 905, 1390 970 C 1200 1035, 965 975, 865 855 C 790 765, 795 660, 890 615 Z"/>
                <path d="M1045 724 C 1146 678, 1272 682, 1378 738 C 1426 796, 1404 875, 1322 908 C 1218 944, 1088 910, 1034 844 C 992 794, 998 746, 1045 724 Z"/>
            </g>
        </svg>
    </div>

    <!-- Depth Layer 2: Minimal Watershed Index Contours -->
    <div class="sn-topo-parallax sn-topo-parallax--near">
        <svg class="sn-topo-svg sn-topo-svg--near" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none">
            <g class="sn-topo-stroke-secondary" stroke-width="1.15" stroke-linecap="round">
                <path d="M-80 460 C 140 410, 320 470, 520 430 C 720 390, 840 490, 1060 465 C 1245 445, 1365 375, 1520 415"/>
                <path d="M220 -40 C 310 120, 470 215, 650 250 C 835 286, 975 180, 1145 210 C 1275 232, 1380 315, 1510 305" stroke-dasharray="7 7"/>
            </g>
        </svg>
    </div>

    <!-- Lightweight Hydrological Radar Ripples & Telemetry Coordinate Nodes -->
    <div class="sn-radar-layer">
        <div class="sn-radar-beacon sn-radar-beacon--tr">
            <span class="sn-radar-ring sn-radar-ring--1"></span>
            <span class="sn-radar-core"></span>
        </div>

        <div class="sn-radar-beacon sn-radar-beacon--bl">
            <span class="sn-radar-ring sn-radar-ring--2"></span>
            <span class="sn-radar-core"></span>
        </div>

        <!-- 3 Subtle Geospatial Telemetry Coordinate Nodes -->
        <span class="sn-telemetry-node sn-telemetry-node--1"></span>
        <span class="sn-telemetry-node sn-telemetry-node--3"></span>
        <span class="sn-telemetry-node sn-telemetry-node--4"></span>
    </div>
</div>
