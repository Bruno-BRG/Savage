use laravel::Application;
use laravel::foundation::ApplicationBuilder;

pub fn create() -> Application {
    configure().create()
}

fn test_db_url() -> String {
    let raw = format!("{}/storage/testing.sqlite", env!("CARGO_MANIFEST_DIR")).replace('\\', "/");
    let path = match raw.as_bytes() {
        [_, b':', ..] => &raw[2..],
        _ => raw.as_str(),
    };
    format!("sqlite://{path}?mode=rwc")
}

pub fn configure() -> ApplicationBuilder {
    crate::configure()
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .with_envs([
            ("APP_ENV", "testing"),
            ("APP_DEBUG", "true"),
            ("DB_CONNECTION", "sqlite"),
            ("DATABASE_URL", test_db_url().as_str()),
            ("CACHE_STORE", "memory"),
            ("SESSION_DRIVER", "memory"),
            ("QUEUE_CONNECTION", "sync"),
            ("MAIL_MAILER", "log"),
        ])
        .refresh_database()
}
