#!/usr/bin/env node

const path = require('path');
const glob = require('glob');
const madge = require('madge');

let config = {
  graphVizOptions: {
    E: {
      dir: "back",
    },
    G: {
      overlap: false,
      splines: true,
      rankdir: "RL",
    },
  },

};

const currDir = path.resolve('.');
const imagePath = currDir + '/dist/component-graph.svg'

glob("./components/**/*+(.component.js|.section.js)", (er, files) => {
  madge(files, config)
    .then((res) => {
      res.image(imagePath);
    }).then(() => {
      console.log('Diagram written to: ' + imagePath);
  });
});
