# SmartVitrines for WooCommerce

Plugin de integração AGTI Analytics / SmartVitrines.

## Requisitos

- WordPress 6.7+
- WooCommerce 9.6.2+ (testado até 10.9)
- PHP 8.2+
- Companion: [aggoogleshopping-woocommerce](https://github.com/agtiengbr/aggoogleshopping-woocommerce) (feed XML)

## Instalação

**Recomendado:** instale pelo [WordPress.org](https://wordpress.org/plugins/smartvitrines/) — **Plugins → Adicionar novo → “SmartVitrines”**.

Alternativa: ZIP da [Release no GitHub](https://github.com/agtiengbr/smartvitrines-woocommerce/releases) ou cópia manual para `wp-content/plugins/smartvitrines`.

1. Ative em **Plugins**
2. **WooCommerce → SmartVitrines**: Public Key, Secret Key, identificador, limites
3. No tenant AGTI: `platform_type=woocommerce`, `platform_url` = URL da loja
4. Instale o `aggoogleshopping` e configure `xml_feed_url` no Dashboard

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
