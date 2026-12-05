<?php

namespace App\Services\Ferramentas;

/**
 * One page per AI video type (user, 2026-12-05: "one page for each type of AI video, so we can create ads for each"),
 * at /ia/<demo> (the demos of Ferramentas::demos()). Each says one promise, shows its own example clip and takes the
 * photo and the email on the spot: the first one is free for someone not yet registered (Ferramentas::criarGratis).
 */
final class PaginasIa
{
    /** @return array<string, array{titulo:string, subtitulo:string, pontos:array<int,string>, foto:string}> */
    public static function textos(): array
    {
        return [
            'drone' => [
                'titulo' => 'Um vídeo de drone, sem drone',
                'subtitulo' => 'Envie uma fotografia da fachada. A IA mostra a casa vista do ar, com um movimento lento de drone sobre o telhado, o terreno e a envolvente.',
                'pontos' => ['Sem piloto, sem licença, sem esperar pelo bom tempo', 'Pronto para o anúncio e para as redes sociais', 'Moradias e casas com terreno à volta'],
                'foto' => 'Fotografia da fachada, de frente e com a casa inteira',
            ],
            'lateral' => [
                'titulo' => 'A sua fotografia ganha movimento',
                'subtitulo' => 'A câmara desliza devagar para o lado, como num gimbal, e o que está perto passa à frente do fundo. Uma fotografia parada vira um plano de cinema.',
                'pontos' => ['Salas, quartos, cozinhas e fachadas', 'Movimento real, não é um zoom', 'Ideal para Reels e para o início de um vídeo'],
                'foto' => 'Fotografia de uma divisão ou do exterior',
            ],
            'avanco' => [
                'titulo' => 'Entre na divisão a partir de uma fotografia',
                'subtitulo' => 'A câmara avança pelo espaço, ou recua, como quem o visita a pé. Os móveis à frente aproximam-se mais depressa do que a parede ao fundo, como numa filmagem.',
                'pontos' => ['Dá a sensação de visita, sem lá ir filmar', 'Interiores e exteriores', 'Cinco segundos que prendem quem passa no feed'],
                'foto' => 'Fotografia de uma divisão ou do exterior',
            ],
            'remodelacao-interior' => [
                'titulo' => 'Mostre a casa remodelada antes da obra',
                'subtitulo' => 'Em timelapse, os operários tiram os azulejos antigos, rebocam, assentam o chão e montam os equipamentos, até à divisão acabada. Venda o potencial, não o estado atual.',
                'pontos' => ['Cozinhas, casas de banho e salas por remodelar', 'Diga o estilo, ou deixe a IA escolher um acabamento de gama alta', 'Para imóveis que precisam de obras e demoram a vender'],
                'foto' => 'Fotografia da divisão como está hoje',
            ],
            'remodelacao-exterior' => [
                'titulo' => 'A fachada renovada, à frente de quem vê',
                'subtitulo' => 'Andaimes, reboco novo, janelas e telhado, tudo pela mão dos operários, até à casa pronta a vender. Uma casa gasta passa a ter futuro.',
                'pontos' => ['Moradias e prédios com a fachada degradada', 'Diga os materiais e as cores, ou deixe a IA escolher', 'Para compradores que não conseguem imaginar a obra'],
                'foto' => 'Fotografia da fachada como está hoje',
            ],
            'remodelacao-ruina' => [
                'titulo' => 'A ruína volta a ser casa',
                'subtitulo' => 'O terreno é limpo, as fundações abertas, e a casa ergue-se de novo sobre as paredes antigas, passo a passo, até ficar habitável.',
                'pontos' => ['Ruínas, casas de pedra e quintas por recuperar', 'Diga que casa quer ver: tipologia, pisos, estilo', 'Venda o projeto, não as pedras'],
                'foto' => 'Fotografia da ruína como está hoje',
            ],
            'construcao' => [
                'titulo' => 'Venda o terreno com a casa que lá cabe',
                'subtitulo' => 'Da fotografia do lote à casa pronta: fundações, estrutura, paredes, telhado e jardim, com a casa que descrever, construída à frente de quem vê.',
                'pontos' => ['Terrenos urbanos e lotes para construção', 'Diga a tipologia e o estilo, ou deixe a IA desenhar uma moradia moderna', 'Quem compra um terreno compra a casa que imagina'],
                'foto' => 'Fotografia do terreno',
            ],
            'planta' => [
                'titulo' => 'A planta do imóvel feita maqueta 3D',
                'subtitulo' => 'Envie a planta de um piso. A casa aparece vista de cima e constrói-se sozinha: primeiro o chão e as paredes, depois a mobília de cada divisão.',
                'pontos' => ['Percebe-se a casa num relance', 'Ideal para imóveis em planta e para T2 e T3', 'Com som, pronto para o anúncio'],
                'foto' => 'Imagem da planta de um piso',
            ],
            'limpeza' => [
                'titulo' => 'Fotografias sem desarrumação, em segundos',
                'subtitulo' => 'Caixas, roupa, carros e caixotes do lixo saem da fotografia, e as paredes, o chão e as janelas ficam exatamente iguais.',
                'pontos' => ['Casas habitadas, em mudanças ou por arrumar', 'Diga o que quer retirar, ou deixe a IA tratar da desarrumação', 'Uma fotografia limpa vende mais do que uma bonita'],
                'foto' => 'Fotografia da divisão ou do exterior',
            ],
        ];
    }
}
