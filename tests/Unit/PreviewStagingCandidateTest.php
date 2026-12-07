<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\PreviewStagingCandidate;
use PHPUnit\Framework\TestCase;

class PreviewStagingCandidateTest extends TestCase
{
    public function test_names_are_opaque_and_attempt_scoped(): void
    {
        $task = str_repeat('a', 64);
        $attempt = str_repeat('b', 64);
        $names = PreviewStagingCandidate::names($task, $attempt);
        $this->assertSame($task.'-'.$attempt, $names['scope']);
        $this->assertNotSame($names, PreviewStagingCandidate::names($task, str_repeat('c', 64)));
        $this->assertNull(PreviewStagingCandidate::names('../original', $attempt));
        $this->assertNull(PreviewStagingCandidate::names($task, '/tmp/a'));
    }

    public function test_limits_include_all_temporary_bytes_and_do_not_overflow(): void
    {
        $this->assertTrue(PreviewStagingCandidate::withinLimits(4, 3, 3, 4, 3, 10));
        $this->assertFalse(PreviewStagingCandidate::withinLimits(4, 3, 4, 4, 3, 10));
        $this->assertFalse(PreviewStagingCandidate::withinLimits(4, 4, 0, 4, 3, 10));
        $this->assertFalse(PreviewStagingCandidate::withinLimits(1, 0, -1, 4, 3, 10));
        $this->assertFalse(PreviewStagingCandidate::withinLimits(PHP_INT_MAX, 1, 0, PHP_INT_MAX, 3, PHP_INT_MAX));
    }

    public function test_cleanup_only_for_exclusive_stopped_attempt_and_known_regular_files(): void
    {
        $scope = str_repeat('a', 64).'-'.str_repeat('b', 64);
        $entry = ['name' => 'original', 'regular' => true, 'symlink' => false, 'hardlinks' => 1];
        $this->assertTrue(PreviewStagingCandidate::cleanupAllowed($scope, $scope, true, true, [$entry]));
        $this->assertFalse(PreviewStagingCandidate::cleanupAllowed($scope, $scope, true, false, [$entry]));
        $this->assertFalse(PreviewStagingCandidate::cleanupAllowed($scope, $scope, false, true, [$entry]));
        $this->assertFalse(PreviewStagingCandidate::cleanupAllowed($scope, '../vault', true, true, [$entry]));
        $this->assertFalse(PreviewStagingCandidate::cleanupAllowed($scope, $scope, true, true, [$entry, $entry]));
        foreach ([['name' => '../notes'], ['symlink' => true], ['regular' => false], ['hardlinks' => 2]] as $change) {
            $this->assertFalse(PreviewStagingCandidate::cleanupAllowed($scope, $scope, true, true, [array_replace($entry, $change)]));
        }
    }
}
