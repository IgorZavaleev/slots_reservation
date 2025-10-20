# ТРЕБОВАНИЯ

- **PHP 8.3**
- **MySQL 8+**
- **Symfony CLI** - [Инструкция тут](https://symfony.com/download)
- в файле .env указано корректное подключение к БД
```dotenv
  DATABASE_URL="mysql://root:pass@127.0.0.1:3306/slots_reservation?serverVersion=5.7"
```

# КОМАНДЫ

### очистка БД и выполнение миграций (выполнять перед запуском сервера и при необходимости очистить базу)

```bash
php bin/console doctrine:database:drop --force; php bin/console doctrine:database:create; php bin/console doctrine:migrations:migrate -n
```

### запуск web-сервера

```bash
symfony local:server:start
```

нужно обратить внимание, на каком порту запустился сервер, чтобы при необходимости поправить порт в "курлах"

### ОБРАЩЕНИЯ К API

#### список слотов

```bash
curl --location 'localhost:8000/slots/availability'
```

#### создание холда 1

```bash
curl --location --request POST 'localhost:8000/slots/1/hold' --header 'Idempotency-Key: 11111111-1111-111-111-111111111111'
```

#### создание холда 2

```bash
curl --location --request POST 'localhost:8000/slots/1/hold' --header 'Idempotency-Key: 22222222-2222-222-222-222222222222'
```

#### создание холда 3

```bash
curl --location --request POST 'localhost:8000/slots/1/hold' --header 'Idempotency-Key: 33333333-3333-333-333-333333333333'
```

#### подтверждение холда 1

```bash
curl --location --request POST 'localhost:8000/holds/1/confirm'
```

#### подтверждение холда 2

```bash
curl --location --request POST 'localhost:8000/holds/2/confirm'
```

#### подтверждение холда 3

```bash
curl --location --request POST 'localhost:8000/holds/3/confirm'
````

#### отмена холда 2

```bash
curl --location --request DELETE 'localhost:8000/holds/2'
```



