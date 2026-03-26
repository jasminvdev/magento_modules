# Invigorate_HelloGraphQl

Simple Magento 2 module that exposes a GraphQL query for a hello message.

## Module Path

`app/code/Invigorate/HelloGraphQl`

## Features

- Adds GraphQL query: `helloWorld`
- Returns a static string message

## GraphQL Query

```graphql
{
  helloWorld
}
```

## Example Response

```json
{
  "data": {
    "helloWorld": "Hello World Mgs"
  }
}
```

## Install / Enable

Run from Magento root:

```bash
php bin/magento module:enable Invigorate_HelloGraphQl
php bin/magento setup:upgrade
php bin/magento cache:clean config graphql_query_resolver_result
```

## Notes

- If another module defines the same GraphQL field (`helloWorld`) and loads after this module, that module can override this resolver.


curl -s -X POST 'http://dev.magento.local/graphql' -H 'Content-Type: application/json' --data-binary '{"query":"{ helloWorld }"}'
{"data":{"helloWorld":"Hello World from Quotation Module"}}