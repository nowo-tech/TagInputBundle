<?php

declare(strict_types=1);

namespace Nowo\TagInputBundle\Form;

use Nowo\TagInputBundle\Form\DataTransformer\TagsToValueTransformer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

use function is_array;
use function is_scalar;
use function is_string;
use function json_encode;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * @extends AbstractType<array<int, string>|string>
 */
final class TagType extends AbstractType
{
    /** Translation key of the bundled placeholder (domain `NowoTagInputBundle`); default of `nowo_tag_input.placeholder`. */
    public const DEFAULT_PLACEHOLDER_KEY = 'tag.placeholder';

    /** Translation key (bundle domain) of the bundled accessible name used when the field has neither label nor aria-label. */
    public const DEFAULT_INPUT_ARIA_LABEL_KEY = 'tag.input_aria_label';

    private const BUNDLE_DOMAIN = 'NowoTagInputBundle';

    /**
     * @param list<string> $defaultWhitelist
     */
    public function __construct(
        private readonly string $defaultValueFormat = ValueFormat::ARRAY->value,
        private readonly bool $defaultTrim = true,
        private readonly ?string $defaultPattern = null,
        private readonly array $defaultWhitelist = [],
        private readonly bool $defaultDuplicates = false,
        private readonly ?int $defaultMaxTags = null,
        private readonly bool $defaultDropdownEnabled = true,
        private readonly string $defaultPlaceholder = '',
        private readonly ?TranslatorInterface $translator = null,
        private readonly string|false|null $defaultInputAriaLabel = null,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new TagsToValueTransformer(
            $options['value_format'],
            $options['trim'],
            $options['pattern'],
            $options['whitelist'],
            $options['duplicates'],
            $options['max_tags'],
        ));
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['tag_container_class'] = $options['container_class'];
        $view->vars['tag_input_class']     = $options['input_class'];
        $placeholder                       = $this->translatePlaceholder($options['placeholder'], $view->vars['translation_domain'] ?? null);
        $view->vars['tag_placeholder']     = $placeholder;
        $view->vars['tag_disabled']        = $options['disabled'];

        $view->vars['attr']['data-controller'] = trim(($view->vars['attr']['data-controller'] ?? '') . ' nowo-tag-input');
        $view->vars['attr']['class']           = trim(($view->vars['attr']['class'] ?? '') . ' ' . $options['input_class']);

        if ($options['max_tags'] !== null) {
            $view->vars['attr']['data-nowo-tag-input-max-tags-value'] = (string) $options['max_tags'];
        }

        if ($options['whitelist'] !== []) {
            $view->vars['attr']['data-nowo-tag-input-whitelist-value'] = json_encode($options['whitelist'], JSON_THROW_ON_ERROR);
        }

        if ($options['pattern'] !== null && $options['pattern'] !== '') {
            $view->vars['attr']['data-nowo-tag-input-pattern-value'] = $options['pattern'];
        }

        $view->vars['attr']['data-nowo-tag-input-duplicates-value']       = $options['duplicates'] ? '1' : '0';
        $view->vars['attr']['data-nowo-tag-input-dropdown-enabled-value'] = $options['dropdown_enabled'] ? '1' : '0';
        $view->vars['attr']['data-nowo-tag-input-placeholder-value']      = $placeholder;
        // The form theme translates the `placeholder` attribute in the field domain: hand it the untranslated option
        // so it is translated once (the translated text was looked up again: a "missing message" in the profiler).
        $view->vars['attr']['placeholder'] = $this->translatesPlaceholder($options['placeholder'], $view->vars['translation_domain'] ?? null)
            ? $options['placeholder']
            : $placeholder;

        $this->buildAccessibleName($view, $options);

        if (!isset($view->vars['value']) || !is_string($view->vars['value'])) {
            $modelData = $form->getData();
            if (is_array($modelData) && $modelData !== []) {
                $view->vars['value'] = json_encode(array_values($modelData), JSON_THROW_ON_ERROR);
            } elseif (is_string($modelData) && $modelData !== '') {
                $tags                = array_map(trim(...), explode(',', $modelData));
                $view->vars['value'] = json_encode(array_values(array_filter($tags, static fn (string $tag): bool => $tag !== '')), JSON_THROW_ON_ERROR);
            }
        }
    }

    /**
     * Accessible name of the visible Tagify input: a string option becomes its `aria-label` (set by the frontend as an
     * attribute, never through Tagify's template); null links the field label (`aria-labelledby`, set by the frontend)
     * with a bundled fallback; false keeps Tagify's default.
     *
     * @param array<string, mixed> $options
     */
    private function buildAccessibleName(FormView $view, array $options): void
    {
        $ariaLabel = $options['input_aria_label'] ?? null;
        if ($ariaLabel === false) {
            return;
        }

        $domain = $view->vars['translation_domain'] ?? null;
        if (is_string($ariaLabel) && $ariaLabel !== '') {
            $view->vars['attr']['data-nowo-tag-input-aria-label-value'] = $this->translateMessage($ariaLabel, is_string($domain) ? $domain : null, $domain === false);

            return;
        }

        $labelAttr = is_array($view->vars['label_attr'] ?? null) ? $view->vars['label_attr'] : [];
        $labelId   = is_string($labelAttr['id'] ?? null) && $labelAttr['id'] !== '' ? $labelAttr['id'] : null;
        $fieldId   = $view->vars['id'] ?? null;
        if ($labelId === null && is_string($fieldId) && $fieldId !== '') {
            $labelId = $fieldId . '_label';
        }

        if ($labelId !== null) {
            $labelAttr['id']                                            = $labelId;
            $view->vars['label_attr']                                   = $labelAttr;
            $view->vars['attr']['data-nowo-tag-input-labelledby-value'] = $labelId;
        }

        $view->vars['attr']['data-nowo-tag-input-default-aria-label-value'] = $this->translator instanceof TranslatorInterface
            ? $this->translator->trans(self::DEFAULT_INPUT_ARIA_LABEL_KEY, [], self::BUNDLE_DOMAIN)
            : 'Tags';
    }

    private function translateMessage(string $message, ?string $domain, bool $domainDisabled): string
    {
        if ($domainDisabled || !$this->translator instanceof TranslatorInterface) {
            return $message;
        }

        return $this->translator->trans($message, [], $domain);
    }

    /**
     * Translates the placeholder with the field translation domain (the data attribute read by the
     * frontend is not translated by Twig). Without a translator, the bundled key renders no placeholder.
     */
    private function translatePlaceholder(string $placeholder, mixed $translationDomain): string
    {
        if ($placeholder === '' || $translationDomain === false) {
            return $placeholder;
        }

        if (!$this->translator instanceof TranslatorInterface) {
            return $placeholder === self::DEFAULT_PLACEHOLDER_KEY ? '' : $placeholder;
        }

        return $this->translator->trans($placeholder, [], is_string($translationDomain) ? $translationDomain : null);
    }

    /**
     * Whether the placeholder is a message of the field domain (non-empty, domain not disabled, translator present).
     */
    private function translatesPlaceholder(string $placeholder, mixed $translationDomain): bool
    {
        return $placeholder !== '' && $translationDomain !== false && $this->translator instanceof TranslatorInterface;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'value_format'       => ValueFormat::from($this->defaultValueFormat),
            'trim'               => $this->defaultTrim,
            'pattern'            => $this->defaultPattern,
            'whitelist'          => $this->defaultWhitelist,
            'duplicates'         => $this->defaultDuplicates,
            'max_tags'           => $this->defaultMaxTags,
            'dropdown_enabled'   => $this->defaultDropdownEnabled,
            'placeholder'        => $this->defaultPlaceholder,
            'input_aria_label'   => $this->defaultInputAriaLabel,
            'container_class'    => 'nowo-tag-input',
            'input_class'        => 'nowo-tag-input__field',
            'empty_data'         => [],
            'required'           => false,
            'translation_domain' => 'NowoTagInputBundle',
        ]);

        $resolver->setAllowedTypes('value_format', [ValueFormat::class, 'string']);
        $resolver->setAllowedValues('value_format', static fn (mixed $value): bool => $value instanceof ValueFormat || ValueFormat::tryFrom((string) $value) !== null);
        $resolver->setAllowedTypes('trim', ['bool']);
        $resolver->setAllowedTypes('pattern', ['null', 'string']);
        $resolver->setAllowedTypes('whitelist', ['array']);
        $resolver->setAllowedTypes('duplicates', ['bool']);
        $resolver->setAllowedTypes('max_tags', ['null', 'int']);
        $resolver->setAllowedTypes('dropdown_enabled', ['bool']);
        $resolver->setAllowedTypes('placeholder', ['string']);
        $resolver->setAllowedTypes('input_aria_label', ['null', 'bool', 'string']);
        $resolver->setAllowedValues('input_aria_label', static fn (mixed $value): bool => $value !== true);
        $resolver->setAllowedTypes('container_class', ['string']);
        $resolver->setAllowedTypes('input_class', ['string']);

        $resolver->setNormalizer('value_format', static function (mixed $options, mixed $value): ValueFormat {
            if ($value instanceof ValueFormat) {
                return $value;
            }

            return ValueFormat::from((string) $value);
        });

        $resolver->setNormalizer('pattern', static function (mixed $options, ?string $value): ?string {
            if ($value !== null && $value !== '' && !TagPattern::isValid($value)) {
                throw new InvalidOptionsException(sprintf('The option "pattern" with value "%s" is not a valid regular expression (expected a regex source without delimiters).', $value));
            }

            return $value;
        });

        $resolver->setNormalizer('whitelist', static fn (mixed $options, array $value): array => array_values(array_map(static fn (mixed $item): string => is_scalar($item) ? (string) $item : '', $value)));

        $resolver->setNormalizer('empty_data', static function (mixed $options, mixed $value): array|string {
            $format = $options['value_format'] ?? ValueFormat::ARRAY;

            if ($format instanceof ValueFormat && $format === ValueFormat::STRING) {
                return '';
            }

            if (is_string($format) && ValueFormat::tryFrom($format) === ValueFormat::STRING) {
                return '';
            }

            return [];
        });
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'nowo_tag_input';
    }
}
