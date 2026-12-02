# Savage Solo — Savage Worlds + Mythic

Site para jogar **Savage Worlds (Edição Aventura)** sozinho, com um oráculo no estilo do **Mythic GME 2e**.
Feito em **Laravel 13** (PHP 8.3), **SQLite** e **Alpine.js**. Não precisa de Node nem de etapa de build.

O visual segue o Oathbound: painéis escuros, abas no topo, gaveta à direita com oráculo e dados.

## O que tem

**Ficha de personagem**
- Raças do livro (Anão, Elfo, Androide...). A raça já dá os dados grátis (ex.: Anão começa com Vigor d6).
- Contagem de pontos: 5 em atributos, 12 em perícias (custo dobrado acima do atributo), até 4 pontos de Complicações e como gastá-los. Jovem e Idoso mudam os totais.
- Complicações, Vantagens (com checagem de requisitos: ✓ ✗ ?), Antecedentes Arcanos, poderes, armas, armaduras, escudos, equipamento, dinheiro e carga.
- Derivadas automáticas: Movimentação, Aparar, Resistência (com armadura), penalidade de ferimentos e fadiga, Benes por sessão.
- Clique em um dado para rolar (com Dado Selvagem, Ases, ampliações e Falha Crítica). Botões de Ataque e Dano em cada arma.
- Exportar e importar a ficha em JSON, imprimir, duplicar.

**Mesa da campanha**
- **Oráculo:** pergunta ao Destino em d100 (Tabela do Destino) ou 2d10 (Teste do Destino), 9 níveis de chance, Fator de Caos 1–9, respostas excepcionais e Eventos Aleatórios em dados iguais.
- **Eventos Aleatórios:** foco do evento (d100) + sentido. Sorteia o enredo ou PNJ das listas (peso 1–3).
- **Tabelas de Sentido:** Ações, Descrições e 9 tabelas de elementos (Locais, Objetos, Personagens, Motivações, Nomes...).
- **Cenas:** teste de cena (esperada, alterada com a Tabela de Ajuste, ou interrompida), fim de cena com Caos ±1.
- **Enredos** com trilha de progresso (10/15/20 e pontos de virada) e **PNJs**.
- **Diário:** cada rolagem, pergunta e nota vira uma entrada, agrupada por cena. Exporta em Markdown.
- **Combate:** Baralho de Ação de 54 cartas (Curingas, Focado, Rápido, Hesitante), heróis, extras e criaturas do bestiário, ferimentos e Abalado.
- **Dados e tabelas:** rolador de Característica e de dano (contra Resistência, com PA), qualquer expressão (`2d6+1`), Tabela de Medo, Lesões, Reação, Fora de Controle, Acerto Crítico de Veículos, Interlúdio e Contratempos de Perseguição.

**Guia** (`/guia`): Complicações (57), Vantagens (134), poderes (54), equipamento, tabelas, regras rápidas, bestiário (39 criaturas) e o manual do oráculo, com busca.

## Rodar no computador

Precisa de PHP 8.3+ (com `pdo_sqlite`) e Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Abra http://127.0.0.1:8000.

Testes: `php artisan test`.

## Onde mexer

Laravel é organizado por pastas. As que importam aqui:

| O que | Onde |
|---|---|
| **Dados do jogo** (Vantagens, Complicações, poderes, armas, tabelas, bestiário, listas do oráculo) | `resources/data/*.json` — edite o JSON; não precisa mexer no código |
| Regras de dados (Ás, Dado Selvagem, dano) | `app/Game/Dice.php`, `app/Game/SavageRoller.php` |
| Oráculo Mythic (destino, eventos, cenas) | `app/Game/Mythic.php` |
| Baralho de Ação | `app/Game/ActionDeck.php` |
| Tabelas roláveis | `app/Game/TableRoller.php` + `resources/data/tables.json` |
| URLs do site | `routes/web.php` |
| Ações da mesa (cada rolagem grava no diário) | `app/Http/Controllers/PlayController.php` |
| Páginas (HTML) | `resources/views/` (Blade). A ficha é `partials/sheet.blade.php` |
| Comportamento da página (ficha, contas de pontos) | `public/js/app.js` (Alpine.js) |
| Visual | `public/css/app.css` |
| Banco de dados | `database/migrations/` — 3 tabelas: `campaigns`, `characters`, `journal_entries` |

A ficha inteira fica numa coluna JSON (`characters.data`). Campos novos entram em `Character::blank()` (`app/Models/Character.php`); fichas antigas recebem o campo sozinhas.

### Acrescentar uma tabela rolável

Em `resources/data/tables.json`, acrescente um objeto com `key`, `name`, `dice` (`"2d6"`, `"1d20"` ou `"card"`), `modifier` e `rows` (`min`, `max`, `text`). Ela aparece na gaveta e no Guia.

### Acrescentar uma tabela de elementos do oráculo

Em `resources/data/mythic.json`, dentro de `elements`, acrescente `"Nome": ["palavra", "palavra", ...]`.

## Publicar (Docker / Coolify)

O `Dockerfile` usa FrankenPHP e SQLite num só container.

1. Defina a variável `APP_KEY` (gere com `php artisan key:generate --show`) e `APP_URL`.
2. Monte um volume em `/app/storage` — o banco fica em `/app/storage/database.sqlite`.
3. Porta **80**. As migrações rodam sozinhas a cada início.

Não há login: quem acessar o endereço vê e muda tudo. Para uso na internet, proteja o acesso (por exemplo, autenticação básica no proxy do Coolify).

## Notas sobre o conteúdo

- Os dados de Savage Worlds vêm dos sumários da edição brasileira (RetroPunk). Os textos são resumos; para a regra completa, use o livro.
- A Tabela do Destino e o Teste do Destino seguem a estrutura do Mythic 2e. As listas de palavras (Ações, Descrições, elementos) são **próprias deste projeto**, em português — não são as listas do livro do Mythic.
- Savage Worlds © Pinnacle Entertainment Group. Mythic GME © Word Mill Games. Projeto de uso pessoal, sem fins comerciais.
