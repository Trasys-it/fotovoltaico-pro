import assert from 'node:assert/strict';
import {estimate,payment} from '../src/lib/fcc.mjs';
const p={f1:65000,f2:35000,f3:20000,yield:1200,area:600,density:.2,target:100,direct:60,price:.2,exportPrice:.08,unitCost:1000,maintenance:1000,fixed:2000,capacity:50,cycles:200,efficiency:90,batteryCost:500,cerShare:0,cerRate:0};
const a=estimate(p),b=estimate(p,true);
assert.equal(a.kwp,100);assert.equal(a.production,120000);assert.equal(a.used,72000);assert.equal(b.delivered,9000);assert.equal(b.exported,38000);assert.equal(b.grid,39000);assert.equal(b.used+b.grid,b.consumption);assert.equal(b.self+b.charged+b.exported,b.production);
assert.equal(payment(12000,0,12),1000);assert.throws(()=>estimate({...p,yield:''}));assert.throws(()=>estimate({...p,direct:101}));assert.throws(()=>payment(100,0,0));assert.equal(estimate({...p,area:100}).kwp,20);
console.log('FCC synthetic checks passed');
