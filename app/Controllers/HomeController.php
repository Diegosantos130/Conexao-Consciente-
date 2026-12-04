<?php
namespace App\Controllers;

use App\Models\PortalCategory;
use App\Models\PortalContent;

// Controlador responsável pela página inicial do portal
class HomeController extends PortalControllerBase
{
    // Essa função busca os conteúdos mais recentes e as categorias no banco de dados e mostra a tela inicial
    public function index(): void
    {
        $this->render('portal/home', [
            'title' => 'Conexão Consciente', // Define o título da página
            'latestContents' => PortalContent::latest(6), // Busca no banco as 6 publicações mais recentes
            'categories' => PortalCategory::all(), // Busca no banco todas as categorias disponíveis
        ]);
    }
}