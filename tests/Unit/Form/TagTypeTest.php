<?php

declare(strict_types=1);

namespace Nowo\TagInputBundle\Tests\Unit\Form;

use Nowo\TagInputBundle\Form\TagType;
use Nowo\TagInputBundle\Form\ValueFormat;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @covers \Nowo\TagInputBundle\Form\TagType
 */
final class TagTypeTest extends TestCase
{
    public function testSubmitReturnsArrayByDefault(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $form = $factory->create(TagType::class, []);
        $form->submit('["php","symfony"]');

        self::assertTrue($form->isSynchronized());
        self::assertSame(['php', 'symfony'], $form->getData());
    }

    public function testSubmitReturnsCommaSeparatedStringWhenConfigured(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $form = $factory->create(TagType::class, '', [
            'value_format' => ValueFormat::STRING,
        ]);
        $form->submit('[{"value":"php"},{"value":"symfony"}]');

        self::assertTrue($form->isSynchronized());
        self::assertSame('php,symfony', $form->getData());
    }

    public function testBuildViewExposesTagVariablesAndDataAttributes(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $form = $factory->create(TagType::class, ['php'], [
            'max_tags'         => 5,
            'whitelist'        => ['php', 'symfony'],
            'pattern'          => '^[a-z]+$',
            'duplicates'       => true,
            'dropdown_enabled' => false,
            'placeholder'      => 'Add tags',
            'container_class'  => 'custom-container',
            'input_class'      => 'custom-input',
            'attr'             => ['data-controller' => 'existing-controller'],
        ]);

        $view = $form->createView();

        self::assertSame('custom-container', $view->vars['tag_container_class']);
        self::assertSame('custom-input', $view->vars['tag_input_class']);
        self::assertSame('Add tags', $view->vars['tag_placeholder']);
        self::assertSame('existing-controller nowo-tag-input', $view->vars['attr']['data-controller']);
        self::assertSame('5', $view->vars['attr']['data-nowo-tag-input-max-tags-value']);
        self::assertSame('["php","symfony"]', $view->vars['attr']['data-nowo-tag-input-whitelist-value']);
        self::assertSame('^[a-z]+$', $view->vars['attr']['data-nowo-tag-input-pattern-value']);
        self::assertSame('1', $view->vars['attr']['data-nowo-tag-input-duplicates-value']);
        self::assertSame('0', $view->vars['attr']['data-nowo-tag-input-dropdown-enabled-value']);
    }

    public function testGetParentAndBlockPrefix(): void
    {
        $type = new TagType();

        self::assertSame(TextType::class, $type->getParent());
        self::assertSame('nowo_tag_input', $type->getBlockPrefix());
    }

    public function testBuildViewEncodesInitialArrayValue(): void
    {
        $type               = new TagType();
        $view               = new FormView();
        $view->vars['attr'] = [];

        $form = $this->createMock(FormInterface::class);
        $form->method('getData')->willReturn(['php', 'symfony']);

        $options = [
            'container_class'  => 'container',
            'input_class'      => 'input',
            'placeholder'      => '',
            'max_tags'         => null,
            'whitelist'        => [],
            'pattern'          => null,
            'duplicates'       => false,
            'dropdown_enabled' => true,
            'disabled'         => false,
        ];

        $type->buildView($view, $form, $options);

        self::assertSame('["php","symfony"]', $view->vars['value']);
    }

    public function testBuildViewEncodesInitialStringValue(): void
    {
        $type               = new TagType();
        $view               = new FormView();
        $view->vars['attr'] = [];

        $form = $this->createMock(FormInterface::class);
        $form->method('getData')->willReturn('alpha, beta');

        $options = [
            'container_class'  => 'container',
            'input_class'      => 'input',
            'placeholder'      => '',
            'max_tags'         => null,
            'whitelist'        => [],
            'pattern'          => null,
            'duplicates'       => false,
            'dropdown_enabled' => true,
            'disabled'         => false,
        ];

        $type->buildView($view, $form, $options);

        self::assertSame('["alpha","beta"]', $view->vars['value']);
        // Neither input_aria_label nor a view id: no label link, only the bundled fallback name.
        self::assertArrayNotHasKey('data-nowo-tag-input-labelledby-value', $view->vars['attr']);
        self::assertArrayNotHasKey('label_attr', $view->vars);
        self::assertSame('Tags', $view->vars['attr']['data-nowo-tag-input-default-aria-label-value']);
    }

    public function testValueFormatStringOptionFromString(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $form = $factory->create(TagType::class, '', [
            'value_format' => 'string',
        ]);
        $form->submit('["a","b"]');

        self::assertSame('a,b', $form->getData());
    }

    public function testInvalidValueFormatIsRejected(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $this->expectException(InvalidOptionsException::class);
        $factory->create(TagType::class, [], ['value_format' => 'invalid']);
    }

    public function testEmptyDataNormalizerUsesEmptyStringForStringFormatOption(): void
    {
        $resolver = new OptionsResolver();
        (new TagType())->configureOptions($resolver);

        $reflection = new ReflectionClass(OptionsResolver::class);
        $property   = $reflection->getProperty('normalizers');
        /** @var array<string, list<callable>> $normalizers */
        $normalizers = $property->getValue($resolver);
        $normalizer  = $normalizers['empty_data'][0];

        self::assertSame('', $normalizer(['value_format' => 'string'], ''));
    }

    public function testBuildViewPreservesExistingStringValue(): void
    {
        $type                = new TagType();
        $view                = new FormView();
        $view->vars['attr']  = [];
        $view->vars['value'] = '["existing"]';

        $form = $this->createMock(FormInterface::class);

        $options = [
            'container_class'  => 'container',
            'input_class'      => 'input',
            'placeholder'      => '',
            'max_tags'         => null,
            'whitelist'        => [],
            'pattern'          => null,
            'duplicates'       => false,
            'dropdown_enabled' => true,
            'disabled'         => true,
        ];

        $type->buildView($view, $form, $options);

        self::assertSame('["existing"]', $view->vars['value']);
        self::assertTrue($view->vars['tag_disabled']);
    }

    /**
     * Simulates FrankenPHP worker with FRANKENPHP_RESET_KERNEL=false: one shared
     * TagType instance must not leak per-field options into the next form build.
     */
    public function testSharedInstanceDoesNotLeakOptionsAcrossConsecutiveBuilds(): void
    {
        $type = new TagType(
            ValueFormat::ARRAY->value,
            true,
            null,
            ['default-only'],
            false,
            10,
            true,
            'Default placeholder',
        );
        $factory = Forms::createFormFactoryBuilder()
            ->addType($type)
            ->getFormFactory();

        $view1 = $factory->create(TagType::class, [], [
            'max_tags'         => 2,
            'whitelist'        => ['php', 'symfony'],
            'pattern'          => '^[a-z]+$',
            'duplicates'       => true,
            'dropdown_enabled' => false,
            'placeholder'      => 'Request one',
        ])->createView();

        $view2 = $factory->create(TagType::class, [])->createView();

        self::assertSame('2', $view1->vars['attr']['data-nowo-tag-input-max-tags-value']);
        self::assertSame('["php","symfony"]', $view1->vars['attr']['data-nowo-tag-input-whitelist-value']);
        self::assertSame('^[a-z]+$', $view1->vars['attr']['data-nowo-tag-input-pattern-value']);
        self::assertSame('1', $view1->vars['attr']['data-nowo-tag-input-duplicates-value']);
        self::assertSame('0', $view1->vars['attr']['data-nowo-tag-input-dropdown-enabled-value']);
        self::assertSame('Request one', $view1->vars['attr']['data-nowo-tag-input-placeholder-value']);

        self::assertSame('10', $view2->vars['attr']['data-nowo-tag-input-max-tags-value']);
        self::assertSame('["default-only"]', $view2->vars['attr']['data-nowo-tag-input-whitelist-value']);
        self::assertArrayNotHasKey('data-nowo-tag-input-pattern-value', $view2->vars['attr']);
        self::assertSame('0', $view2->vars['attr']['data-nowo-tag-input-duplicates-value']);
        self::assertSame('1', $view2->vars['attr']['data-nowo-tag-input-dropdown-enabled-value']);
        self::assertSame('Default placeholder', $view2->vars['attr']['data-nowo-tag-input-placeholder-value']);

        $form1 = $factory->create(TagType::class, [], [
            'whitelist' => ['php'],
            'max_tags'  => 1,
        ]);
        $form1->submit('["php","symfony"]');
        self::assertFalse($form1->isSynchronized());

        $form2 = $factory->create(TagType::class, []);
        $form2->submit('["default-only","other"]');
        self::assertFalse($form2->isSynchronized());
    }

    public function testInvalidPatternIsRejected(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $this->expectException(InvalidOptionsException::class);
        $factory->create(TagType::class, [], ['pattern' => '([a-z']);
    }

    public function testPatternWithSlashIsAccepted(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $form = $factory->create(TagType::class, [], ['pattern' => '^[a-z]+/[a-z]+$']);
        $form->submit('["foo/bar"]');

        self::assertTrue($form->isSynchronized());
        self::assertSame(['foo/bar'], $form->getData());
    }

    public function testNumericWhitelistIsNormalizedToStrings(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType())
            ->getFormFactory();

        $form = $factory->create(TagType::class, [], ['whitelist' => [1, 2, ['x']]]);
        self::assertSame(['1', '2', ''], $form->getConfig()->getOption('whitelist'));

        $form->submit('["2"]');
        self::assertTrue($form->isSynchronized());
        self::assertSame(['2'], $form->getData());
    }

    public function testPlaceholderIsTranslatedWithTheFieldTranslationDomain(): void
    {
        $translator = $this->createTranslator(['NowoTagInputBundle' => ['tag.placeholder' => 'Añade etiquetas y pulsa Enter']]);
        $factory    = Forms::createFormFactoryBuilder()
            ->addType(new TagType(defaultPlaceholder: TagType::DEFAULT_PLACEHOLDER_KEY, translator: $translator))
            ->getFormFactory();

        $view = $factory->create(TagType::class)->createView();

        self::assertSame('Añade etiquetas y pulsa Enter', $view->vars['tag_placeholder']);
        self::assertSame('Añade etiquetas y pulsa Enter', $view->vars['attr']['data-nowo-tag-input-placeholder-value']);
        self::assertSame(TagType::DEFAULT_PLACEHOLDER_KEY, $view->vars['attr']['placeholder'], 'The form theme translates the attribute once.');
    }

    public function testPlaceholderUsesCustomTranslationDomain(): void
    {
        $translator = $this->createTranslator(['app' => ['form.tags.placeholder' => 'Type a tag']]);
        $factory    = Forms::createFormFactoryBuilder()
            ->addType(new TagType(translator: $translator))
            ->getFormFactory();

        $view = $factory->create(TagType::class, null, [
            'placeholder'        => 'form.tags.placeholder',
            'translation_domain' => 'app',
        ])->createView();

        self::assertSame('Type a tag', $view->vars['attr']['data-nowo-tag-input-placeholder-value']);
    }

    public function testPlaceholderIsNotTranslatedWhenTranslationDomainIsFalse(): void
    {
        $translator = $this->createTranslator(['NowoTagInputBundle' => ['tag.placeholder' => 'translated']]);
        $factory    = Forms::createFormFactoryBuilder()
            ->addType(new TagType(translator: $translator))
            ->getFormFactory();

        $view = $factory->create(TagType::class, null, [
            'placeholder'        => 'tag.placeholder',
            'translation_domain' => false,
        ])->createView();

        self::assertSame('tag.placeholder', $view->vars['attr']['data-nowo-tag-input-placeholder-value']);
    }

    public function testBundledPlaceholderKeyIsDroppedWithoutTranslator(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType(new TagType(defaultPlaceholder: TagType::DEFAULT_PLACEHOLDER_KEY))
            ->getFormFactory();

        $view = $factory->create(TagType::class)->createView();
        self::assertSame('', $view->vars['attr']['data-nowo-tag-input-placeholder-value']);

        $literal = $factory->create(TagType::class, null, ['placeholder' => 'Add tags'])->createView();
        self::assertSame('Add tags', $literal->vars['attr']['data-nowo-tag-input-placeholder-value']);
    }

    public function testEmptyPlaceholderIsNotTranslated(): void
    {
        $translator = $this->createTranslator(['NowoTagInputBundle' => ['' => 'should not be used']]);
        $factory    = Forms::createFormFactoryBuilder()
            ->addType(new TagType(translator: $translator))
            ->getFormFactory();

        $view = $factory->create(TagType::class)->createView();
        self::assertSame('', $view->vars['attr']['data-nowo-tag-input-placeholder-value']);
    }

    public function testInputAriaLabelStringIsTranslatedInTheFieldDomain(): void
    {
        $translator = $this->createTranslator(['app' => ['form.tags.aria' => 'Skills list']]);
        $factory    = Forms::createFormFactoryBuilder()->addType(new TagType(translator: $translator))->getFormFactory();

        $view = $factory->create(TagType::class, null, ['input_aria_label' => 'form.tags.aria', 'translation_domain' => 'app'])->createView();

        self::assertSame('Skills list', $view->vars['attr']['data-nowo-tag-input-aria-label-value']);
        self::assertArrayNotHasKey('data-nowo-tag-input-labelledby-value', $view->vars['attr']);
        self::assertArrayNotHasKey('id', $view->vars['label_attr'] ?? []);
    }

    public function testInputAriaLabelStringIsKeptWithoutTranslatorOrDomain(): void
    {
        $plain = Forms::createFormFactoryBuilder()->addType(new TagType())->getFormFactory();
        $view  = $plain->create(TagType::class, null, ['input_aria_label' => 'Skills'])->createView();
        self::assertSame('Skills', $view->vars['attr']['data-nowo-tag-input-aria-label-value']);

        $translator = $this->createTranslator(['NowoTagInputBundle' => ['Skills' => 'translated']]);
        $factory    = Forms::createFormFactoryBuilder()->addType(new TagType(translator: $translator))->getFormFactory();
        $view       = $factory->create(TagType::class, null, ['input_aria_label' => 'Skills', 'translation_domain' => false])->createView();
        self::assertSame('Skills', $view->vars['attr']['data-nowo-tag-input-aria-label-value']);
    }

    public function testNullInputAriaLabelLinksTheFieldLabel(): void
    {
        $translator = $this->createTranslator(['NowoTagInputBundle' => ['tag.input_aria_label' => 'Etiquetas']]);
        $factory    = Forms::createFormFactoryBuilder()->addType(new TagType(translator: $translator))->getFormFactory();

        $view = $factory->createNamed('skills', TagType::class)->createView();

        self::assertSame('skills_label', $view->vars['label_attr']['id']);
        self::assertSame('skills_label', $view->vars['attr']['data-nowo-tag-input-labelledby-value']);
        self::assertSame('Etiquetas', $view->vars['attr']['data-nowo-tag-input-default-aria-label-value']);
        self::assertArrayNotHasKey('data-nowo-tag-input-aria-label-value', $view->vars['attr']);
    }

    public function testNullInputAriaLabelKeepsAnExistingLabelIdAndFallsBackToLiteralTagsWithoutTranslator(): void
    {
        $factory = Forms::createFormFactoryBuilder()->addType(new TagType())->getFormFactory();

        $view = $factory->createNamed('skills', TagType::class, null, ['label_attr' => ['id' => 'my-label', 'class' => 'x']])->createView();

        self::assertSame('my-label', $view->vars['label_attr']['id']);
        self::assertSame('x', $view->vars['label_attr']['class']);
        self::assertSame('my-label', $view->vars['attr']['data-nowo-tag-input-labelledby-value']);
        self::assertSame('Tags', $view->vars['attr']['data-nowo-tag-input-default-aria-label-value']);
    }

    public function testEmptyInputAriaLabelBehavesLikeNull(): void
    {
        $factory = Forms::createFormFactoryBuilder()->addType(new TagType())->getFormFactory();

        $view = $factory->createNamed('skills', TagType::class, null, ['input_aria_label' => ''])->createView();

        self::assertSame('skills_label', $view->vars['attr']['data-nowo-tag-input-labelledby-value']);
    }

    public function testFalseInputAriaLabelKeepsTagifyDefault(): void
    {
        $factory = Forms::createFormFactoryBuilder()->addType(new TagType())->getFormFactory();

        $view = $factory->createNamed('skills', TagType::class, null, ['input_aria_label' => false])->createView();

        foreach (['aria-label', 'labelledby', 'default-aria-label'] as $name) {
            self::assertArrayNotHasKey('data-nowo-tag-input-' . $name . '-value', $view->vars['attr']);
        }
        self::assertArrayNotHasKey('id', $view->vars['label_attr'] ?? []);
    }

    public function testBundleDefaultInputAriaLabelIsUsedAndTrueIsRejected(): void
    {
        $factory = Forms::createFormFactoryBuilder()->addType(new TagType(defaultInputAriaLabel: false))->getFormFactory();
        $view    = $factory->createNamed('skills', TagType::class)->createView();
        self::assertArrayNotHasKey('data-nowo-tag-input-labelledby-value', $view->vars['attr']);

        $this->expectException(InvalidOptionsException::class);
        $factory->create(TagType::class, null, ['input_aria_label' => true]);
    }

    /**
     * @param array<string, array<string, string>> $catalogue
     */
    private function createTranslator(array $catalogue): TranslatorInterface
    {
        return new class($catalogue) implements TranslatorInterface {
            /**
             * @param array<string, array<string, string>> $catalogue
             */
            public function __construct(private readonly array $catalogue)
            {
            }

            public function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
            {
                return $this->catalogue[$domain ?? 'messages'][$id] ?? $id;
            }

            public function getLocale(): string
            {
                return 'es';
            }
        };
    }
}
