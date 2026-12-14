<?php
// Vorübergehende Messung: Antwortzeit von PHP ohne WordPress. Wird nach der Messung wieder entfernt.
header( 'Cache-Control: no-store' );
header( 'Content-Type: text/plain' );
echo 'ok';
