<?php

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Companienv\Application;
use Companienv\Companion;
use Companienv\Extension\Chained;
use Companienv\IO\FileSystem\NativePhpFileSystem;
use Companienv\IO\InMemoryInteraction;

class FeatureContext implements Context
{
    private $interaction;

    private $fileSystem;

    private $companion;

    private ?\Throwable $failure = null;

    public function __construct()
    {
        $this->fileSystem = new NativePhpFileSystem(getcwd());
    }

    /**
     * @Given the file :path contains:
     */
    public function theFileContains($path, PyStringNode $string)
    {
        $this->fileSystem->write($path, $string->getRaw());
    }

    /**
     * @Given the file :path does not exist
     */
    public function theFileDoesNotExist($path)
    {
        if ($this->fileSystem->exists($path)) {
            $this->fileSystem->delete($path);
        }
    }

    /**
     * @Then the file :path should exist
     */
    public function theFileShouldExist($path)
    {
        if (!$this->fileSystem->exists($path)) {
            throw new \RuntimeException(sprintf('The file "%s" does not exist', $path));
        }
    }

    /**
     * @When I run the companion with the following answers:
     * @When I run the companion
     */
    public function iRunTheCompanionWithTheFollowingAnswers(?TableNode $table = null)
    {
        $this->companion = new Companion(
            $this->fileSystem,
            $this->interaction = new InMemoryInteraction($table !== null ? $table->getRowsHash() : []),
            new Chained(Application::defaultExtensions())
        );

        $this->companion->fillGaps();

        echo $this->interaction->getBuffer();
    }

    /**
     * @When I run the companion expecting a failure with the following answers:
     */
    public function iRunTheCompanionExpectingAFailure(TableNode $table)
    {
        try {
            $this->iRunTheCompanionWithTheFollowingAnswers($table);
        } catch (\Throwable $failure) {
            $this->failure = $failure;
        }
    }

    /**
     * @Then the companion should have failed with :message
     */
    public function theCompanionShouldHaveFailedWith($message)
    {
        if ($this->failure === null || !str_contains($this->failure->getMessage(), $message)) {
            throw new \RuntimeException(sprintf('Expected a failure with "%s", got: %s', $message, $this->failure?->getMessage() ?? 'no failure'));
        }
    }

    /**
     * @Then the file :path should contain:
     */
    public function theFileShouldContain($path, PyStringNode $string)
    {
        $found = trim($this->fileSystem->getContents($path));
        $expected = trim($string->getRaw());

        if ($found !== $expected) {
            throw new \RuntimeException(sprintf(
                'Found following instead: %s',
                $found
            ));
        }
    }

    /**
     * @Then the variable :name in :path should be :value
     */
    public function theVariableShouldBe($name, $path, $value)
    {
        $variables = (new \Symfony\Component\Dotenv\Dotenv())->parse($this->fileSystem->getContents($path), $path);

        if (($variables[$name] ?? null) !== $value) {
            throw new \RuntimeException(sprintf(
                'Found %s instead, file contains: %s',
                var_export($variables[$name] ?? null, true),
                $this->fileSystem->getContents($path)
            ));
        }
    }

    /**
     * @Then the companion's output will look like that:
     */
    public function theCompanionsOutputWillLookLikeThat(PyStringNode $string)
    {
        $found = strip_tags(trim($this->interaction->getBuffer()));
        $expected = trim($string->getRaw());

        if ($found !== $expected) {
            throw new \RuntimeException(sprintf(
                'Found the following instead: %s',
                function_exists('xdiff_string_diff') ? xdiff_string_diff($expected, $found) : $found
            ));
        }
    }

    /**
     * @Then the companion's output should be empty
     */
    public function theCompanionsOutputShouldBeEmpty()
    {
        $found = strip_tags(trim($this->interaction->getBuffer()));

        if (!empty($found)) {
            throw new \RuntimeException(sprintf(
                'Found the following instead: %s',
                $found
            ));
        }
    }

    /**
     * @BeforeScenario
     */
    public function cleanTestFilesBeforeScenario(BeforeScenarioScope $scope)
    {
        $this->cleanTestFiles();
    }

    protected function cleanTestFiles()
    {
        if ($this->fileSystem->exists(Application::defaultFile())) {
            $this->fileSystem->delete(Application::defaultFile());
        }
        if ($this->fileSystem->exists(Application::defaultDistributionFile())) {
            $this->fileSystem->delete(Application::defaultDistributionFile());
        }
        if ($this->fileSystem->exists('/tmp/file-to-propagate')) {
            $this->fileSystem->delete('/tmp/file-to-propagate');
        }
        if ($this->fileSystem->exists('/tmp/github.pem')) {
            $this->fileSystem->delete('/tmp/github.pem');
        }
    }
}
