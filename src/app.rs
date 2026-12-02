use laravel::foundation::ApplicationBuilder;
use laravel::Application;

use crate::routes;

pub fn configure() -> ApplicationBuilder {
    Application::configure()
        .with_migrations(laravel::db::migrations!("database/migrations"))
        .with_routing(|routing, _| {
            routing
                .web(routes::web::routes)
                .api(routes::api::routes)
                .channels(routes::channels::routes)
                .health("/up");
        })
        .with_middleware(|middleware, _| {
            middleware.trust_proxies(["*"]);
        })
}

pub fn create() -> Application {
    configure().create()
}
