/** Offline assertions against the actual Railway SDK, without an account or project token. */
import assert from "node:assert/strict";
import { createRailwayContext, project } from "railway/iac";
import spec from "./railway.ts";

for (const environment of ["staging", "production"]) {
  const definition = await spec(createRailwayContext({ environment }), project);
  const resources = new Map(definition.resources.map(item => [item.address, item]));
  assert.equal(resources.size, 4);
  const database = resources.get("service.MariaDB");
  const shop = resources.get("service.shop");
  assert.equal(shop.build.builder, "DOCKERFILE");
  assert.equal(shop.build.dockerfilePath, "Dockerfile");
  assert.equal(shop.deploy.healthcheckPath, "/railway-health.php");
  assert.equal(shop.deploy.healthcheckTimeout, 300);
  assert.equal(shop.variables.PORT.value, "80");
  assert.equal(shop.variables.WP_ENVIRONMENT_TYPE.value, environment);
  assert.equal(database.volumeAttachments.database.mountPath, "/var/lib/mysql");
  assert.equal(shop.volumeAttachments.uploads.mountPath, "/var/www/html/wp-content/uploads");
  for (const suffix of ["HOST", "NAME", "USER", "PASSWORD"]) {
    const value = shop.variables["WORDPRESS_DB_" + suffix];
    assert.equal(value.resource, database.address);
    assert(value.output === "RAILWAY_PRIVATE_DOMAIN" || value.output in database.variables);
  }
  assert.equal(Object.keys(shop.variables).filter(key => key.endsWith("_SALT") || key.endsWith("_KEY")).length, 8);
  assert(!("KG_SEARCH_INDEX" in shop.variables));
  assert(definition.variables.ignore.includes("shop/KG_SEARCH_INDEX"));
  if (environment === "production") {
    assert.equal(shop.variables.KG_SITE_URL.value, "https://www.maroni-biene.at");
    assert.equal(shop.networking.customDomains["www.maroni-biene.at"].port, 80);
  } else {
    assert.equal(shop.variables.KG_SITE_URL, undefined);
    assert.deepEqual(shop.networking.customDomains, {});
  }
  console.log(environment + " · Dockerfile, database variables, persistent volumes, domain and release switch checked");
}
