# Business product/service enquiry APIs

Replace `https://malisetu.com` and `YOUR_SANCTUM_TOKEN` as needed. All enquiry APIs require a Sanctum bearer token and use JSON.

Use active item IDs owned by another account. Replace example IDs with real IDs. Send a positive integer in `quantity` (1–4294967295). Omission defaults to 1 for new requests. Older records return null. Price stays as supplied and is never multiplied by quantity.

Create and detail responses include `data.enquiry.quantity`. General and received lists include `data.data[].quantity`. Product, service and business lists include `data.enquiries.data[].quantity`.

## 1. Enquire about another user's product

```bash
curl --location 'https://malisetu.com/api/business/enquiries' \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN' \
  --data '{
    "product_id": 12,
    "quantity": 3,
    "price": 1499.00,
    "description": "I need 3 units. Please confirm final price, availability and delivery time to Pune."
  }'
```

## 2. Enquire about another user's service

```bash
curl --location 'https://malisetu.com/api/business/enquiries' \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN' \
  --data '{
    "service_id": 8,
    "quantity": 2,
    "price": 5000.00,
    "description": "Please share the scope, earliest available date and whether travel charges are included."
  }'
```

Send exactly one of `product_id` or `service_id`. `price` is optional; when omitted, the current catalog price is copied into the enquiry. A user cannot enquire about their own business.

## 3. List enquiries sent or received by the logged-in user

```bash
curl --location --get 'https://malisetu.com/api/business/enquiries' \
  --header 'Accept: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN' \
  --data-urlencode 'per_page=20' \
  --data-urlencode 'page=1'
```

The response includes enquiries created by the logged-in user and enquiries received by businesses owned by that user.

## 4. Get complete enquiry details

```bash
curl --location 'https://malisetu.com/api/business/enquiries/25' \
  --header 'Accept: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN'
```

The response contains the enquiring user's name/email/phone/photo, the product or service, and the business, business owner, and category. Only the sender or receiving business owner can view it.

## 5. Product enquiries (owner)

```bash
curl --location 'https://malisetu.com/api/business/products/12/enquiries?page=1&per_page=20' \
  --header 'Accept: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN'
```

## 6. Service enquiries (owner)

```bash
curl --location 'https://malisetu.com/api/business/services/8/enquiries?page=1&per_page=20' \
  --header 'Accept: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN'
```

## 7. All received enquiries (owner)

```bash
curl --location 'https://malisetu.com/api/business/enquiries/received?page=1&per_page=20' \
  --header 'Accept: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN'
```

## 8. Business enquiries (owner sees received, others see their own sent enquiries)

```bash
curl --location 'https://malisetu.com/api/business/7/enquiries?page=1&per_page=20' \
  --header 'Accept: application/json' \
  --header 'Authorization: Bearer YOUR_SANCTUM_TOKEN'
```
