# Núcleo de Dados — API PHP

API **CRUD** em **PHP 8 + PDO** sobre o MySQL `NucleoDeDados`, sem framework e sem
Composer. É um exemplo didático que expõe **o mesmo contrato** da API FastAPI
(`ch-oDeFabrica`), permitindo que o mesmo frontend Angular consuma qualquer uma
das duas.

Recursos: **Clientes**, **Fornecedores**, **Produtos** e **Vendas**.

---

## Requisitos

- PHP **8.1+** com a extensão `pdo_mysql`
- MySQL **8** (ou MariaDB compatível)

No Ubuntu/Debian:

```bash
sudo apt install php-cli php-mysql
```

---

## Estrutura

```
.
├── database/
│   └── NucleoDeDados.sql      # schema + dados de exemplo
├── public/
│   ├── index.php              # front controller, CORS e rotas
│   └── .htaccess              # rewrite para Apache
├── src/
│   ├── Database.php           # conexão PDO (singleton)
│   ├── Response.php           # helpers de JSON, corpo e validação
│   ├── Router.php             # rotas com parâmetros {id}
│   └── Controllers/
│       ├── ClienteController.php
│       ├── FornecedorController.php
│       ├── ProdutoController.php
│       └── VendaController.php
└── .env.example
```

---

## Banco de dados

O script cria o database `NucleoDeDados`, as quatro tabelas com chaves
estrangeiras, um usuário de aplicação e dados de exemplo:

```bash
mysql -u root -p < database/NucleoDeDados.sql
```

> **Já tem o banco?** Não rode o script: apenas aponte o `.env` para o seu
> schema. As tabelas esperadas são `TdClientes`, `tdFornecedores`,
> `tdProdutos` e `tdVendas`.

---

## Configuração

```bash
cp .env.example .env
```

Edite o `.env`:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=NucleoDeDados
DB_USER=nucleo
DB_PASSWORD=sua_senha
```

O `.env` é lido a cada requisição — não precisa reiniciar o servidor após
alterá-lo.

---

## Rodando

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

Teste:

```bash
curl http://127.0.0.1:8080/health
curl http://127.0.0.1:8080/clientes
```

Em **Apache**, use `public/` como `DocumentRoot`; o `.htaccess` já redireciona
tudo para o front controller. A API também aceita ser servida sob `/api`
(ex.: `http://localhost/api/clientes`).

---

## Rotas

| Método | Rota | Descrição |
|---|---|---|
| GET | `/health` | status da API |
| GET | `/clientes` | lista (filtros `?nome=&email=`) |
| POST | `/clientes` | cria |
| PUT | `/clientes/{id}` | atualiza |
| DELETE | `/clientes/{id}` | remove |
| GET/POST/PUT/DELETE | `/fornecedores` | mesmo padrão |
| GET/POST/PUT/DELETE | `/produtos` | lista com `fornecedor_nome` |
| GET/POST/PUT/DELETE | `/vendas` | lista com `cliente_nome` / `produto_nome` |

### Exemplos de payload

```json
// POST /clientes
{
  "nome": "Ana Souza",
  "Documento": "123.456.789-00",
  "Telefone": "(11) 99999-1111",
  "email": "ana@exemplo.com",
  "Endereco": "Rua das Flores, 100",
  "Estado": "SP"
}
```

```json
// POST /produtos
{
  "Idfornecedor": 1,
  "Codigo": "P-004",
  "Descricao": "Arruela 8mm",
  "Estoque": 200,
  "preco": 0.20
}
```

```json
// POST /vendas
{
  "idCliente": 1,
  "idProduto": 1,
  "Quantidade": 10,
  "valor": 7.50
}
```

Os nomes de campo seguem o schema legado: `Documento`, `Telefone`, `Endereco`,
`Estado`, `Codigo`, `Descricao`, `Estoque`, `preco`, `Quantidade`. A leitura é
tolerante a maiúsculas/minúsculas nesses campos.

---

## CORS

A API libera `Access-Control-Allow-Origin: *` para facilitar o desenvolvimento
local com o frontend Angular. Em produção, restrinja às origens reais.

---

## Projetos relacionados

- **Frontend Angular** — consome esta API e a FastAPI (mesmo contrato),
  configurável em `src/environments/environment.ts`.
- **API FastAPI** — [`norbertelli/ch-oDeFabrica`](https://github.com/norbertelli/ch-oDeFabrica).
