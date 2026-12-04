<?php
// Local TPS instance definition. Production stays disabled pending verified migration.
return [
 'project'=>'Fotovoltaico Pro',
 'slug'=>'fotovoltaico-pro',
 'owner'=>'Trasys',
 'domain'=>'fotovoltaicopro.it',
 'version'=>'0.1.4',
 'session_prefix'=>'FVP',
 'private_dir'=>'fotovoltaicopro-private',
 'environments'=>[
  'staging'=>['host'=>'staging.fotovoltaicopro.it','enabled'=>true,'db_name_pattern'=>'/^[a-z0-9]+_fv_stage$/D','sections_off'=>['commerce','logistics','products','stock']],
 ],
];
