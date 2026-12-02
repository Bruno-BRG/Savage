use laravel::prelude::*;
use laravel::view::View;

use crate::game::{Dice, GameData, Mythic};
use crate::models::Character;

pub async fn index() -> View {
    let data = GameData::global();
    let dice = Dice::new();
    let mythic = Mythic::new(&dice, data);

    view(
        "guide",
        data! {
            game => data.for_client(),
            mythic_data => data.get("mythic"),
            fate_chart => mythic.chart("standard"),
            blank => Character::blank("Novo herói"),
        },
    )
}
