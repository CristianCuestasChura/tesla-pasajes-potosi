<?php
declare(strict_types=1);require dirname(__DIR__).'/src/core.php';try{echo 'Reservas vencidas: '.expirePending()."\n";}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
