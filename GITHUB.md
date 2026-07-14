# Criar o repositório remoto

O token local não tem permissão `createRepository` na org. Crie manualmente:

```bash
gh repo create agtiengbr/smartvitrines-woocommerce --private --source=. --remote=origin --push
```

Ou no GitHub UI: New repository → `agtiengbr/smartvitrines-woocommerce`, depois:

```bash
git remote add origin git@github.com:agtiengbr/smartvitrines-woocommerce.git
git push -u origin main
```
