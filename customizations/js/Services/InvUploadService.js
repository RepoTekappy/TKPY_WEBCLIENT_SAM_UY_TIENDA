prismApp.service('FileService', function() {
    var files = [];

    this.getFiles = function() {
        return files;
    };

    this.addFile = function(file) {
        files.push(file);
    };

    this.removeFile = function(index) {
        files.splice(index, 1);
    };

    this.clearFiles = function() {
        files.length = 0;
    };

});
