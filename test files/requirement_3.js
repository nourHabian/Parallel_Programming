import http from 'k6/http';
import { check } from 'k6';

export const options = {
  vus: 10,
  duration: '20s',
};

export default function () {
  const payload = JSON.stringify({
    store_id: 1,
    name: "Test Product",
    quantity: 5,
    price: 99.99
  });

  const params = {
    headers: {
      'Content-Type': 'application/json',
    },
  };

  const res = http.post('http://127.0.0.1:8001/api/products', payload, params);

  check(res, {
    'status is 201': (r) => r.status === 201,
  });
}