<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

/**
 * Motor de plantillas Twig sobre app/Views.
 * Las páginas del sitio las arma el frontend (SPA); acá quedan las plantillas
 * generadas en el servidor (como el cuerpo de los mails), usando herencia y composición.
 */
final class View
{
    private Environment $twig;

    // $viewsPath: carpeta raíz de las plantillas (app/Views).
    public function __construct(private string $viewsPath)
    {
        $loader = new FilesystemLoader($viewsPath);
        $this->twig = new Environment($loader, [
            'autoescape'       => 'name',
            'strict_variables' => true,
            'cache'            => false,
        ]);

        $this->twig->addFilter(new TwigFilter('money', static fn (float|int $amount): string => money((float) $amount)));
    }

    /**
     * Renderiza la plantilla Twig con $data y devuelve su salida.
     *
     * @param string $template Ruta relativa sin extensión (ej. 'emails/order') o con extensión '.twig'.
     */
    public function render(string $template, array $data = []): string
    {
        $resolved = $this->resolveTemplate($template);

        try {
            return $this->twig->render($resolved, $data);
        } catch (LoaderError $e) {
            throw new RuntimeException("Vista no encontrada: {$template}", 0, $e);
        }
    }

    private function resolveTemplate(string $template): string
    {
        if (str_ends_with($template, '.twig')) {
            return $template;
        }

        foreach (['.html.twig', '.txt.twig'] as $ext) {
            if (is_file($this->viewsPath . '/' . $template . $ext)) {
                return $template . $ext;
            }
        }

        throw new RuntimeException("Vista no encontrada: {$template}");
    }
}
