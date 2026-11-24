const path = require('path');
const glob = require('glob');
const fs = require('fs');

const output = {};

glob('components/**/*.schema.js', (error, files) => {
  files.forEach((filename) => {
    component = require(path.resolve(filename));
    output[component.schema.title] = component;
  });

  fs.writeFileSync('dist/components.json', JSON.stringify(output));
});
