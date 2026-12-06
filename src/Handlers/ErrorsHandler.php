<?php

/**
 * ErrorHandler.php
 * @Auteur: Christophe Dufour
 * 
 * Gère les erreurs du frameword et les enregistre
 */

declare(strict_types=1);

namespace ChrisDfr\Framework\Handlers;

use ChrisDfr\Framework\View\View;
use DateTime;
use ErrorException;
use Override;
use SplFileObject;
use Throwable;

class ErrorsHandler extends Error
{
    protected array $phpErrors = [
        E_WARNING => "Warning",
        E_NOTICE => "Notice",
        E_STRICT => "Strict",
        E_RECOVERABLE_ERROR => "Recoverable Error",
        E_DEPRECATED => "Deprecated"
    ];

    /**
     * Intercepte les erreurs lancées par php
     * 
     * @throws ErrorException
     * 
     * @return bool
     */
    #[Override]
    public function errorHandler(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        if (!(error_reporting() & $errno)) {
            // Ce code d'erreur n'est pas inclus dans error_reporting.
            return false;
        }

        if ($errno === E_DEPRECATED || $errno === E_USER_DEPRECATED) {
            // Ne pas lancer d'exception pour les avertissements d'obsolescence, car de nouvelles ou inattendues
            // obsolescences pourraient casser l'application.
            return false;
        }

        throw new ErrorException($errstr, 0, $errno, $errfile, $errline);

        return true;
    }

    /**
     * Intercepte les exeptions lancées
     * 
     * @param Throwable $ex
     * 
     * @return void
     */
    #[Override]
    public function exceptionHandler(Throwable $ex): void
    {
        if(!is_null($this->filename)) {
            $time = new DateTime();
            $file = new SplFileObject($this->filename, "a");

            if(get_class($ex) == "ErrorException") {
                $string = $time->format("[Y-m-d à H:i]") . " [" . "ErrorException: " . $this->phpErrors[$ex->getSeverity()] . "] Fichier: " . 
                        basename($ex->getFile()) . " (Ligne " . $ex->getLine() . ")" . PHP_EOL . 
                        "Message: " . $ex->getMessage() . PHP_EOL;
                $string = $time->format("[Y-m-d à H:i]") . " Message: " . $ex->getMessage() . PHP_EOL .
                        "  [" . "ErrorException: " . $this->phpErrors[$ex->getSeverity()] . "] Fichier: " . 
                        basename($ex->getFile()) . " (Ligne " . $ex->getLine() . ")" . PHP_EOL;
            }
            else {
                $string = $time->format("[Y-m-d à H:i]") . " Message: " . $ex->getMessage() . PHP_EOL .
                        "  [" . get_class($ex) . "] Fichier: " . basename($ex->getFile()) . 
                        " (Ligne " . $ex->getLine() . ")" . PHP_EOL;
            }

            $i = 1;
            foreach($ex->getTrace() as $arr) {
                if($i == 1) {
                    $string = $string . '  Trace: ' . $i . ") " . basename($arr['file']) . '(' . $arr['line'] . '): Fonction: ' . $arr['function'] . '()' . PHP_EOL;
                }
                else {
                    $string = $string . '         ' . $i . ") " . basename($arr['file']) . '(' . $arr['line'] . '): Fonction: ' . $arr['function'] . '()' . PHP_EOL;
                }
                $i++;
            }

            $string = $string . PHP_EOL;

            $file->fwrite($string);
        }
        
        if(get_class($ex) == "ErrorException") {
            $string = "ErrorException: " . $this->phpErrors[$ex->getSeverity()] . ": " . $ex->getMessage() . " in " . basename($ex->getFile()) . ":" . $ex->getLine();
        }
        else {
            $string = get_class($ex) . ": " . $ex->getMessage() . " in " . basename($ex->getFile()) . ":" . $ex->getLine();            
        }

        //var_dump($ex->getTrace());
        //exit;

        $view = new View($this->app);
        $view->viewFile = $this->view;
        $view->setData('error', $string);

        $this->app->httpResponse->view = $view;
        $this->app->httpResponse->render();
    }

}
