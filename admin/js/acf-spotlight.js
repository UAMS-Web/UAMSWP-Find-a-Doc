// Provider Spotlight: Location to Feature offers only the locations of the
// provider picked in the form, before the resource is saved.
(function (acf) {
  if (!acf) {
    return;
  }

  var PROVIDER = 'field_clinical_resource_spotlight_provider';
  var LOCATION = 'field_clinical_resource_spotlight_location';

  acf.addFilter('select2_ajax_data', function (data) {
    if (data.field_key === LOCATION) {
      var provider = acf.getField(PROVIDER);
      data.uamswp_spotlight_provider = (provider && provider.val()) || 0;
    }
    return data;
  });

  // A location picked for one provider does not carry over to another
  acf.addAction('new_field/key=' + PROVIDER, function (provider) {
    var current = provider.val();

    provider.on('change', function () {
      if (provider.val() === current) {
        return;
      }
      current = provider.val();

      var location = acf.getField(LOCATION);
      if (location) {
        location.$input().val(null).trigger('change');
      }
    });
  });
})(window.acf);
