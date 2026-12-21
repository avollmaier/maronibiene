// Use with a dedicated, empty project. Link the shop source separately in Railway.
import { defineRailway, image, project, service, volume } from "railway/iac";

const region = "europe-west4-drams3a";
const secret = () => ({ generator: "${{secret(64)}}", isSealed: true });

export default defineRailway(ctx => {
  const production = ctx.isEnvironment("production");
  const database = volume("database", { region });
  const uploads = volume("uploads", { region });
  const db = service("MariaDB", {
    source: image("mariadb:11.4.13@sha256:70cc072b29b4a89ae07abb2d4da2c64678a7f2dfe092751bb51c87d67dc1338b"),
    replicas: { [region]: 1 },
    volumeMounts: { "/var/lib/mysql": database },
    env: {
      MARIADB_DATABASE: "maronibiene",
      MARIADB_USER: "maronibiene",
      MARIADB_PASSWORD: secret(),
      MARIADB_ROOT_PASSWORD: secret(),
    },
  });
  const shop = service("shop", {
    build: { builder: "DOCKERFILE", dockerfilePath: "Dockerfile" },
    replicas: { [region]: 1 },
    volumeMounts: { "/var/www/html/wp-content/uploads": uploads },
    healthcheck: "/railway-health.php",
    healthcheckTimeout: 300,
    deploy: { restartPolicyType: "ON_FAILURE", restartPolicyMaxRetries: 5 },
    domains: production ? [{ domain: "www.maroni-biene.at", port: 80 }] : [],
    env: {
      PORT: "80",
      WORDPRESS_DB_HOST: db.env.RAILWAY_PRIVATE_DOMAIN,
      WORDPRESS_DB_NAME: db.env.MARIADB_DATABASE,
      WORDPRESS_DB_USER: db.env.MARIADB_USER,
      WORDPRESS_DB_PASSWORD: db.env.MARIADB_PASSWORD,
      WORDPRESS_TABLE_PREFIX: "wp_",
      WORDPRESS_AUTH_KEY: secret(),
      WORDPRESS_SECURE_AUTH_KEY: secret(),
      WORDPRESS_LOGGED_IN_KEY: secret(),
      WORDPRESS_NONCE_KEY: secret(),
      WORDPRESS_AUTH_SALT: secret(),
      WORDPRESS_SECURE_AUTH_SALT: secret(),
      WORDPRESS_LOGGED_IN_SALT: secret(),
      WORDPRESS_NONCE_SALT: secret(),
      WP_ENVIRONMENT_TYPE: production ? "production" : "staging",
      ...(production ? { KG_SITE_URL: "https://www.maroni-biene.at" } : {}),
    },
  });
  return project("maronibiene", {
    // Admin credentials, optional release switch and mail settings stay in Railway.
    variables: { ignore: ["RAILWAY_*", "shop/KG_ADMIN_*", "shop/KG_SEARCH_INDEX", "shop/SMTP_*"] },
    resources: [db, shop, database, uploads],
  });
});
