import http from 'k6/http';
import { check, sleep } from 'k6';

export let options = {
    stages: [
        { duration: '30s', target: 50 },   // ramp up
        { duration: '1m', target: 50 },    // steady load
        { duration: '30s', target: 0 },    // ramp down
    ],
    thresholds: {
        http_req_duration: ['p(95)<500'], // 95% under 500ms target
        http_req_failed: ['rate<0.01'],
    },
};

const BASE_URL = 'http://127.0.0.1:8001/api';

export default function () {

    let res = http.get(`${BASE_URL}/products/top`);

    check(res, {
        'status is 200': (r) => r.status === 200,
        'response not empty': (r) => r.body && r.body.length > 0,
    });

    sleep(1);
}