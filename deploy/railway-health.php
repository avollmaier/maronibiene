<?php
/** Lightweight process health check; readiness is verified separately after deployment. */
header( 'Content-Type: text/plain; charset=utf-8' );
header( 'Cache-Control: no-store' );
http_response_code( 200 );
echo "ok\n";
