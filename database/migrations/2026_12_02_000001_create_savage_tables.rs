use laravel::db::AnyTransaction;

pub async fn migrate(tx: &mut AnyTransaction<'_>) -> laravel::Result<()> {
    tx.schema()
        .create("campaigns", |table| {
            table.id();
            table.string("name");
            table.string("setting").nullable();
            table.integer("chaos_factor").default(5);
            table.string("chaos_flavor").length(20).default("standard");
            table.integer("scene").default(1);
            table.text("scene_title").nullable();
            table.json("threads").nullable();
            table.json("npcs").nullable();
            table.json("keyed_scenes").nullable();
            table.json("combat").nullable();
            table.text("notes").nullable();
            table.timestamps();
        })
        .await?;

    tx.schema()
        .create("characters", |table| {
            table.id();
            table
                .foreign_id("campaign_id")
                .nullable()
                .constrained()
                .null_on_delete();
            table.string("name");
            table.json("data");
            table.timestamps();
        })
        .await?;

    tx.schema()
        .create("journal_entries", |table| {
            table.id();
            table
                .foreign_id("campaign_id")
                .constrained()
                .cascade_on_delete();
            table.string("kind").length(32);
            table.integer("scene").default(1);
            table.string("title").nullable();
            table.text("body").nullable();
            table.json("data").nullable();
            table.timestamps();

            table.index(["campaign_id", "scene"]);
        })
        .await
}
