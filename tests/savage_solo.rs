use app::game::{ActionDeck, Dice, GameData, Mythic, SavageRoller};
use app::models::{Campaign, Character};
use laravel::model::create;
use laravel::testing::prelude::*;

#[test]
fn mythic_2e_rules_and_savage_engine() {
    let data = GameData::global();

    // 99% extreme: ExYes 1..=20, ExNo impossible
    let d20 = Dice::with_sequence(vec![20]);
    let r20 = Mythic::new(&d20, data)
        .fate("certo", 9, "chart", "standard", "normal")
        .unwrap();
    assert_eq!(r20["yes"], true);
    assert_eq!(r20["exceptional"], true);

    let d100 = Dice::with_sequence(vec![100]);
    let r100 = Mythic::new(&d100, data)
        .fate("certo", 9, "chart", "standard", "normal")
        .unwrap();
    assert_eq!(r100["yes"], false);
    assert_eq!(r100["exceptional"], false);

    // 1% extreme: ExYes impossible, ExNo 81..=100
    let d81 = Dice::with_sequence(vec![81]);
    let r81 = Mythic::new(&d81, data)
        .fate("impossivel", 1, "chart", "standard", "normal")
        .unwrap();
    assert_eq!(r81["yes"], false);
    assert_eq!(r81["exceptional"], true);

    // Chaos flavors
    let dice = Dice::with_sequence(vec![5, 1, 2]);
    let m = Mythic::new(&dice, data);
    assert_eq!(m.chance("50_50", 1, "mid").unwrap(), 25);
    assert_eq!(m.chance("50_50", 1, "low").unwrap(), 35);
    assert_eq!(m.chance("50_50", 9, "none").unwrap(), 50);

    // Thread Discovery Check: 5 + 5 = 10 -> Flashpoint +2
    let disc = m.thread_discovery(5);
    assert_eq!(disc["total"], 10);
    assert_eq!(disc["delta"], 2);
    assert_eq!(disc["flashpoint"], true);

    // Elements roll 2 distinct words
    let d_el = Dice::with_sequence(vec![1, 2]);
    let el = Mythic::new(&d_el, data).element("Ações de Combate", 2).unwrap();
    assert_eq!(el["words"].as_array().unwrap().len(), 2);

    // Savage Worlds exploding trait roll & damage
    let d_sw = Dice::with_sequence(vec![6, 3, 2]);
    let tr = SavageRoller::new(&d_sw).trait_roll(6, 0, true, 6, 4).unwrap();
    assert_eq!(tr.total, 9);
    assert!(tr.success);
    assert_eq!(tr.raises, 1);

    // Action Deck 54 cards & joker priority
    assert_eq!(ActionDeck::full_deck().len(), 54);
    assert!(ActionDeck::value("JK-R") > ActionDeck::value("A♠"));
}

#[laravel::test]
async fn home_guide_and_health_render_cleanly(app: Application) -> laravel::Result<()> {
    app.get("/up").await.assert_ok();
    app.get("/")
        .await
        .assert_ok()
        .assert_see("SAVAGE SOLO");
    app.get("/guia")
        .await
        .assert_ok()
        .assert_see("Oráculo (Mythic GME 2e)");

    Ok(())
}

#[laravel::test]
async fn campaign_and_character_flow_works(app: Application) -> laravel::Result<()> {
    let campaign = create!(Campaign {
        name: "Faroeste Sombrio".to_string(),
        setting: Some("Deadlands".to_string()),
        threads: Some(json!([])),
        npcs: Some(json!([])),
        keyed_scenes: Some(json!([])),
    })
    .await?;

    let hero = create!(Character {
        campaign_id: Some(campaign.id),
        name: "Silas".to_string(),
        data: Character::blank("Silas"),
    })
    .await?;

    app.get(&format!("/campanhas/{}", campaign.id))
        .await
        .assert_ok()
        .assert_see("Faroeste Sombrio")
        .assert_see("Silas")
        .assert_see("Tabela do Destino (d100)");

    app.get(&format!("/personagens/{}", hero.id))
        .await
        .assert_ok()
        .assert_see("Silas");

    // Manual scene advance (+1 without digital d10)
    app.post(&format!("/campanhas/{}/mesa/cena", campaign.id))
        .json(json!({ "title": "Chegada na mina", "manual": true }))
        .await
        .assert_ok();

    let updated = Campaign::find_or_fail(campaign.id).await?;
    assert_eq!(updated.scene, 2);

    // Fate question with NPC behavior mode
    app.post(&format!("/campanhas/{}/mesa/destino", campaign.id))
        .json(json!({ "question": "O xerife saca a arma?", "odds": "provavel", "method": "chart", "context": "npc_behavior" }))
        .await
        .assert_ok();

    // Thread discovery check
    app.post(&format!("/campanhas/{}/mesa/descoberta", campaign.id))
        .json(json!({ "thread": "Encontrar o traidor", "progress": 4 }))
        .await
        .assert_ok();

    Ok(())
}
