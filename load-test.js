
import http from 'k6/http';
import { check, sleep, fail } from 'k6';
import { Trend, Rate, Counter } from 'k6/metrics';

const BASE_URL =
    __ENV.BASE_URL || 'http://localhost:8080';

const USERNAME = __ENV.TEST_USER;
const PASSWORD = __ENV.TEST_PASSWORD;

const mainDuration = new Trend('main_duration', true);
const ordersDuration = new Trend('orders_duration', true);
const chatDuration = new Trend('chat_duration', true);

const operationErrors = new Rate('operation_errors');
const operationRequests = new Counter('operation_requests');

export const options = {
    vus: Number(__ENV.VUS || 1),
    duration: __ENV.DURATION || '60s',

    noCookiesReset: true,

    summaryTrendStats: [
        'avg',
        'med',
        'min',
        'max',
        'p(90)',
        'p(95)',
        'p(99)',
    ],
};

let authenticated = false;

function authenticate() {
    if (!USERNAME || !PASSWORD) {
        fail('Test credentials are required');
    }

    const response = http.post(
        `${BASE_URL}/services/loginProcess.php`,
        {
            username: USERNAME,
            password: PASSWORD,
        },
        {
            redirects: 0,
            tags: { endpoint: 'login' },
        }
    );

    const success = check(response, {
        'login successful': (r) =>
            r.status === 302 &&
            (r.headers.Location || '')
                .includes('main.php'),
    });

    if (!success) {
        fail(`Authentication failed: ${response.status}`);
    }

    authenticated = true;
}

function measure(url, metric, name, validator) {
    const response = http.get(
        `${BASE_URL}${url}`,
        {
            redirects: 0,
            tags: { endpoint: name },
        }
    );

    metric.add(response.timings.duration);

    const success = check(response, {
        [`${name}: valid response`]: validator,
    });

    operationErrors.add(!success);
    operationRequests.add(1);
}

export default function () {
    if (!authenticated) {
        authenticate();
    }

    measure(
        '/main.php',
        mainDuration,
        'main',
        (r) => r.status === 200
    );

    measure(
        '/orders.php',
        ordersDuration,
        'orders',
        (r) => r.status === 200
    );

    measure(
        '/services/chatPollProcess.php?action=unread',
        chatDuration,
        'chat',
        (r) => {
            try {
                return r.status === 200 &&
                    typeof r.json('unreadTotal') === 'number';
            } catch (_) {
                return false;
            }
        }
    );

    sleep(1);
}