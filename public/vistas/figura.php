<?php

/** @var string $tono */
/** @var string $clave */
if (!isset($tono, $clave)) {
    http_response_code(404);
    return;
}
?>
<svg class="figura <?= escapar($tono) ?>" aria-hidden="true" viewBox="0 0 84 84">
    <defs>
        <radialGradient id="<?= escapar($clave) ?>-cabeza" cx="35%" cy="25%" r="72%">
            <stop class="luz"/><stop offset=".55" class="medio"/><stop offset="1" class="sombra"/>
        </radialGradient>
        <radialGradient id="<?= escapar($clave) ?>-torso" cx="39%" cy="24%" r="76%">
            <stop class="luz"/><stop offset=".5" class="medio"/><stop offset="1" class="sombra"/>
        </radialGradient>
        <linearGradient id="<?= escapar($clave) ?>-brazos" x2=".75" y2="1">
            <stop class="medio"/><stop offset="1" class="sombra"/>
        </linearGradient>
    </defs>
    <ellipse class="base" cx="42" cy="80" rx="26" ry="2.5" opacity=".28"/>
    <path d="M31 39C17 43 11 56 11 69c0 4 2 6 6 6l5-2 3-19h34l3 19 5 2c4 0 6-2 6-6 0-13-6-26-20-30Z"
          fill="url(#<?= escapar($clave) ?>-brazos)"/>
    <path d="M42 37c-14 0-23 12-24 35-.2 4 2 6 6 7 12 3 24 3 36 0 4-1 6.2-3 6-7-1-23-10-35-24-35Z"
          fill="url(#<?= escapar($clave) ?>-torso)"/>
    <circle cx="42" cy="22" r="18.5" fill="url(#<?= escapar($clave) ?>-cabeza)"/>
</svg>
