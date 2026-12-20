#!/bin/bash

mkdir -p test-results

for vus in 1 5 10 20 50; do
    for run in 1 2 3; do

        echo "Testing: $vus VUs, run $run"

        k6 run \
            -e VUS="$vus" \
            -e DURATION=60s \
            --summary-export="test-results/results-${vus}-${run}.json" \
            load-test.js \
            | tee "test-results/results-${vus}-${run}.txt"

        sleep 15

    done
done