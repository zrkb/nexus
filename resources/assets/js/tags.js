import Tagify from '@yaireo/tagify';

document.querySelectorAll('[data-role="tagsinput"]').forEach((element) => {
    new Tagify(element, {
        originalInputValueFormat: valuesArr => valuesArr.map(item => item.value).join(',')
    });
});
