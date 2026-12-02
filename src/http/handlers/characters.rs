use laravel::http::{Download, UploadedFile};
use laravel::model::{create, update};
use laravel::prelude::*;
use laravel::view::View;
use serde_json::{Value, json};

use crate::game::GameData;
use crate::http::handlers::campaigns;
use crate::models::{Campaign, Character};

#[laravel::input]
#[validate(anyone)]
pub struct StoreCharacter {
    #[validate(max_length(120))]
    pub name: Option<String>,
    pub campaign_id: Option<i64>,
}

#[laravel::input]
#[validate(anyone)]
pub struct UpdateCharacter {
    #[validate(required)]
    pub data: Value,
}

#[laravel::input]
#[validate(anyone)]
pub struct ImportCharacter {
    #[validate(required, max_kilobytes(2048))]
    pub file: UploadedFile,
}

pub async fn store(Valid(form): Valid<StoreCharacter>) -> laravel::Result<Redirect> {
    let name = form
        .name
        .filter(|s| !s.trim().is_empty())
        .unwrap_or_else(|| "Novo herói".to_string());

    let campaign_id = match form.campaign_id {
        Some(cid) if Campaign::find(cid).await?.is_some() => Some(cid),
        _ => None,
    };

    let character = create!(Character {
        campaign_id,
        name: name.clone(),
        data: Character::blank(&name),
    })
    .await?;

    if let Some(cid) = campaign_id {
        return Ok(
            Redirect::to(format!("/campanhas/{cid}")).with_query([("tab", format!("hero-{}", character.id))])
        );
    }

    Ok(redirect!(show, &character))
}

pub async fn show(character: Character) -> View {
    view(
        "characters.show",
        data! {
            character,
            game => GameData::global().for_client(),
            blank => Character::blank("Novo herói"),
        },
    )
}

pub async fn update_character(
    mut character: Character,
    Valid(form): Valid<UpdateCharacter>,
) -> laravel::Result<Json<Value>> {
    let sheet = Character::merge_blank(&form.data);
    let name: String = sheet
        .get("name")
        .and_then(|v| v.as_str())
        .map(str::trim)
        .filter(|s| !s.is_empty())
        .unwrap_or("Sem nome")
        .chars()
        .take(120)
        .collect();

    update!(character { name, data: sheet }).await?;

    Ok(Json(json!({ "ok": true, "updated_at": character.updated_at.to_string() })))
}

pub async fn duplicate(character: Character) -> laravel::Result<Redirect> {
    let copy_name = format!("{} (cópia)", character.name);
    let mut data = character.data.clone();
    if let Some(obj) = data.as_object_mut() {
        obj.insert("name".to_string(), json!(copy_name));
    }

    let copy = create!(Character {
        campaign_id: character.campaign_id,
        name: copy_name,
        data,
    })
    .await?;

    Ok(redirect!(show, &copy))
}

pub async fn destroy(character: Character) -> laravel::Result<Redirect> {
    character.delete().await?;

    Ok(Redirect::to("/").with("status", "Personagem apagado."))
}

pub async fn export(character: Character) -> Download {
    let slug: String = character
        .name
        .chars()
        .map(|c| if c.is_ascii_alphanumeric() { c.to_ascii_lowercase() } else { '-' })
        .collect::<String>()
        .trim_matches('-')
        .to_string();
    let filename = format!("{}.json", if slug.is_empty() { "heroi" } else { &slug });
    let payload = json!({
        "app": "savage-solo-character",
        "version": 1,
        "name": character.name,
        "data": character.data,
    });
    let body = serde_json::to_string_pretty(&payload).unwrap_or_default();

    Download::new(filename, body)
}

pub async fn import(Valid(form): Valid<ImportCharacter>) -> laravel::Result<Redirect> {
    let bytes = form.file.bytes().await?;
    let Ok(json) = serde_json::from_slice::<Value>(&bytes) else {
        return Ok(Redirect::back().with("error", "Arquivo JSON inválido."));
    };

    if json.get("app").and_then(|v| v.as_str()) != Some("savage-solo-character")
        || json.get("data").and_then(|v| v.as_object()).is_none()
    {
        return Ok(Redirect::back().with(
            "error",
            "Arquivo não reconhecido. Use uma ficha exportada por este site.",
        ));
    }

    let name = json
        .get("name")
        .and_then(|v| v.as_str())
        .unwrap_or("Herói")
        .to_string();
    let data = Character::merge_blank(&json["data"]);

    let ch = create!(Character {
        campaign_id: None,
        name,
        data,
    })
    .await?;

    let _ = campaigns::show;
    Ok(redirect!(show, &ch))
}
