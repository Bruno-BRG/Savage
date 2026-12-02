use laravel::http::middleware::PreventRequestForgery;
use laravel::prelude::*;

use crate::http::handlers::{campaigns, characters, guide, home, play};

pub fn routes(route: &mut Router) {
    route.get("/", home::index);
    route.get("/guia", guide::index);

    // Campanhas
    route.post("/campanhas", campaigns::store);
    route.post("/campanhas/importar", campaigns::import);
    route.get("/campanhas/{campaign}", campaigns::show);
    route.put("/campanhas/{campaign}", campaigns::update_campaign);
    route.delete("/campanhas/{campaign}", campaigns::destroy);
    route.post("/campanhas/{campaign}/herois", campaigns::attach);
    route.get("/campanhas/{campaign}/exportar", campaigns::export);
    route.get("/campanhas/{campaign}/diario.md", campaigns::export_journal);

    // Mesa: oráculo, dados, tabelas, combate e diário
    route.post("/campanhas/{campaign}/mesa/destino", play::fate);
    route.post("/campanhas/{campaign}/mesa/evento", play::event);
    route.post("/campanhas/{campaign}/mesa/sentido", play::meaning);
    route.post("/campanhas/{campaign}/mesa/cena", play::scene);
    route.post("/campanhas/{campaign}/mesa/fim-de-cena", play::end_scene);
    route.post("/campanhas/{campaign}/mesa/descoberta", play::thread_discovery);
    route.post("/campanhas/{campaign}/mesa/caracteristica", play::trait_roll);
    route.post("/campanhas/{campaign}/mesa/dano", play::damage);
    route.post("/campanhas/{campaign}/mesa/dados", play::dice);
    route.post("/campanhas/{campaign}/mesa/tabela", play::table);
    route.post("/campanhas/{campaign}/mesa/cartas", play::deal);
    route.post("/campanhas/{campaign}/mesa/fim-de-combate", play::end_combat);
    route.post("/campanhas/{campaign}/mesa/nota", play::note);
    route.patch("/campanhas/{campaign}/mesa/diario/{entry}", play::update_entry);
    route.delete("/campanhas/{campaign}/mesa/diario/{entry}", play::delete_entry);

    // Rolagens avulsas (sem campanha)
    route.post("/rolar/caracteristica", play::standalone_trait);
    route.post("/rolar/dano", play::standalone_damage);
    route.post("/rolar/dados", play::standalone_dice);
    route.post("/rolar/tabela", play::standalone_table);

    // Personagens
    route.post("/personagens", characters::store);
    route.post("/personagens/importar", characters::import);
    route.get("/personagens/{character}", characters::show);
    route.put("/personagens/{character}", characters::update_character);
    route.delete("/personagens/{character}", characters::destroy);
    route.post("/personagens/{character}/duplicar", characters::duplicate);
    route.get("/personagens/{character}/exportar", characters::export);

    route
        .fallback(async || laravel::abort(404))
        .without_middleware::<PreventRequestForgery>();
}
