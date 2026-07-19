# SmartVitrines for WooCommerce

Plugin de integração AGTI Analytics / SmartVitrines.

## Requisitos

- WordPress 6.7+
- WooCommerce 9.6.2+ (testado até 10.9)
- PHP 8.2+
- Companion: [aggoogleshopping-woocommerce](https://github.com/agtiengbr/aggoogleshopping-woocommerce) (feed XML)

## Instalação

1. Copie esta pasta para `wp-content/plugins/smartvitrines` ou instale o ZIP da Release
2. Ative em **Plugins**
3. **WooCommerce → SmartVitrines**: Public Key, Secret Key, identificador, limites
4. No tenant AGTI: `platform_type=woocommerce`, `platform_url` = URL da loja
5. Instale o `aggoogleshopping` e configure `xml_feed_url` no Dashboard

## Endpoint de pedido (worker)

```
GET {platform_url}/wp-json/smartvitrines/v1/order/{id}
Authorization: Bearer {secret_key}
```

## Dev (Docker)

Ver [woocommerce-smartvitrines](../woocommerce-smartvitrines) — API URL tipicamente `http://host.docker.internal:18080`.

## Shortcodes

- `[smartvitrines_recommendations]` — vitrine (contexto PDP)
- `[smartvitrines_cart]` — vitrine do carrinho (temas com Cart Block)

## WordPress.org (maintainers)

Publication checklist, SVN assets, and ZIP rebuild: see `WORDPRESS-ORG.md` in the repository (not shipped in the installable plugin ZIP).
