<?php
/* GET q -> up to 12 South India areas/towns with PIN code, for the type-ahead place boxes.
   Typing a PIN code (or its first digits) also works. */
require dirname(__DIR__) . '/inc/bootstrap.php';
header('Cache-Control: public, max-age=86400');
json_out(place_search(get('q'), 12));
