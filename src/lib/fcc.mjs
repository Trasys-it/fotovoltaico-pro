export function estimate(p, storage=false) {
  const num=(key)=>{const v=p[key]; if(v===''||v==null||!Number.isFinite(Number(v))||Number(v)<0)throw Error('Dato non valido: '+key);return Number(v)};
  const consumption=num('f1')+num('f2')+num('f3'), yieldKwh=num('yield'), area=num('area'), density=num('density'), target=num('target')/100;
  const direct=num('direct')/100, price=num('price'), exportPrice=num('exportPrice'), unitCost=num('unitCost'), maintenance=num('maintenance'), fixed=num('fixed');
  if(!consumption||!yieldKwh||!density||!area||target<=0||target>1||direct>1||density>1||!unitCost)throw Error('Verificare consumi, superficie, resa, densità, costo e percentuali.');
  const kwp=Math.floor(Math.min(consumption*target/yieldKwh,area*density)*10)/10;
  if(!kwp)throw Error('Superficie o potenza insufficiente.');
  const production=kwp*yieldKwh, self=Math.min(consumption,production*direct);
  const capacity=storage?num('capacity'):0, cycles=storage?num('cycles'):0, efficiency=storage?num('efficiency')/100:0;
  if(efficiency>1||cycles>366)throw Error('Verificare rendimento e cicli annui equivalenti.');
  const charged=efficiency>0?Math.min(production-self,capacity*cycles,(consumption-self)/efficiency):0;
  const delivered=charged*efficiency, used=self+delivered, exported=Math.max(0,production-self-charged), grid=consumption-used;
  const cerShare=num('cerShare')/100, cerRate=num('cerRate');
  if(cerShare>1)throw Error('Quota CER non valida.');
  const shared=exported*cerShare, revenue=exported*exportPrice+shared*cerRate;
  const investment=kwp*unitCost+(storage?capacity*num('batteryCost'):0);
  const before=consumption*price+fixed, after=grid*price+fixed, benefit=before-after+revenue-maintenance;
  const range=[benefit*.85,benefit*1.15].sort((a,b)=>a-b);
  return {consumption,kwp,production,self,charged,delivered,used,exported,grid,shared,revenue,investment,before,after,benefit,range,payback:benefit>0?investment/benefit:null,coverage:used/consumption};
}
export function payment(principal, annualRate, months, residual=0){
  if(![principal,annualRate,months,residual].every(Number.isFinite)||principal<0||annualRate<0||months<1||!Number.isInteger(months)||residual<0||residual>principal)throw Error('Condizioni finanziarie non valide.');
  const r=annualRate/1200;
  return r===0?(principal-residual)/months:(principal-residual*Math.exp(-months*Math.log1p(r)))*r/(-Math.expm1(-months*Math.log1p(r)));
}
