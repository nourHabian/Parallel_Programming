import http from 'k6/http';
import { check, sleep } from 'k6';


export const options = {
  vus: 100,           
  duration: '15s',    
};

export default function () {

  
  const urls = [
    'http://localhost:8000/api/stores',
    'http://localhost:8000/api/products',
    'http://localhost:8000/api/stores/2/products',
    'http://localhost:8000/api/stores/1/products',
  ];

  const randomUrl = urls[Math.floor(Math.random() * urls.length)];

  
  const res = http.get(randomUrl);

  check(res, {
    'status is 200': (r) => r.status === 200,
    'response not empty': (r) => r.body && r.body.length > 0,
  });

  
  sleep(0.1);
}