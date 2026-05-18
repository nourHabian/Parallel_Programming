import http from 'k6/http';
import { check } from 'k6';

export const options = { 
 vus: 50,
 duration: '30s', 
}; 

export default function () {
 const res = http.get('http://127.0.0.1:8001/api/products'); 
 check(res, { 
  'status is 200 or 429': (r) => r.status === 200 || r.status === 429, 
 }); 
}